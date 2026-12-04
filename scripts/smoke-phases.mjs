/**
 * Phase 2–11 checks, run by smoke-test.mjs after the Phase 1 checks.
 */
import { io as ioClient } from 'socket.io-client';

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

export async function run({ client, check, section, PASSWORD, API }) {
  const ORIGIN = new URL(API).origin;
  const stamp = Date.now();

  async function login(email, password = PASSWORD) {
    const c = client();
    const r = await c.req('POST', '/auth/login', { email, password });
    if (r.status !== 200) throw new Error(`login failed for ${email}: ${r.status}`);
    return c;
  }
  async function register(name) {
    const c = client();
    const r = await c.req('POST', '/auth/register', { name, email: `${name.toLowerCase().replace(/\W/g, '')}.${stamp}@example.com`, password: 'Smoke#Test123' });
    if (r.status !== 201) throw new Error(`register failed: ${JSON.stringify(r.json)}`);
    return { c, user: r.json.data.user };
  }

  /** Socket.IO client authenticated with a test client's cookie; records events. */
  function socketFor(c) {
    const events = [];
    const socket = ioClient(ORIGIN, {
      path: '/socket.io',
      transports: ['websocket'],
      extraHeaders: c.cookie ? { Cookie: c.cookie } : {},
      reconnection: false,
    });
    for (const ev of ['order:created', 'order:updated', 'notification:new', 'inventory:updated', 'camera:session']) {
      socket.on(ev, (payload) => events.push({ ev, payload }));
    }
    const ready = new Promise((resolve) => {
      socket.on('connect', () => resolve(true));
      socket.on('connect_error', () => resolve(false));
    });
    return { socket, events, ready };
  }
  const waitFor = async (events, pred, ms = 3000) => {
    const end = Date.now() + ms;
    while (Date.now() < end) {
      const hit = events.find(pred);
      if (hit) return hit;
      await sleep(50);
    }
    return null;
  };

  const admin = await login('admin@example.com');
  const chef = await login('chef@example.com');
  const customer = await login('customer@example.com');

  const catalogRes = await customer.req('GET', '/catalog');
  const categories = catalogRes.json?.data?.categories ?? [];
  const ing = Object.fromEntries(categories.flatMap((c) => c.ingredients.map((i) => [i.name, i])));
  const cat = Object.fromEntries(categories.map((c) => [c.name, c]));
  const bowl = [
    { ingredientId: ing['Brown rice'].id, quantity: 1 },
    { ingredientId: ing['Grilled chicken breast'].id, quantity: 2 },
    { ingredientId: ing['Cucumber'].id, quantity: 1 },
    { ingredientId: ing['Tahini'].id, quantity: 1 },
  ];
  const bowlPrice = ing['Brown rice'].priceCents + 2 * ing['Grilled chicken breast'].priceCents + ing['Cucumber'].priceCents + ing['Tahini'].priceCents;
  const bowlKcal = Math.round(ing['Brown rice'].calories + 2 * ing['Grilled chicken breast'].calories + ing['Cucumber'].calories + ing['Tahini'].calories);

  const setStock = (name, quantityAvailable, extra = {}) =>
    chef.req('PATCH', `/kitchen/inventory/${ing[name].id}`, { quantityAvailable, ...extra });
  const stockOf = async (name) => {
    const r = await chef.req('GET', '/kitchen/inventory');
    return r.json.data.find((x) => x.name === name)?.quantityAvailable;
  };

  // Save stock levels so we can restore them at the end.
  const originalInventory = (await chef.req('GET', '/kitchen/inventory')).json.data;

  // ───────────────────────────────────────────────────────────────────
  await section('Phase 2 — Ingredients & nutrition (admin management)', async () => {
    check('public catalog lists 5 categories with ingredients', categories.length >= 5 && Object.keys(ing).length >= 26);
    check('ingredients expose price + macros', typeof ing['Quinoa'].priceCents === 'number' && typeof ing['Quinoa'].protein === 'number');
    const forbidden = await customer.req('POST', '/admin/ingredients', {});
    check('customer cannot manage ingredients → 403', forbidden.status === 403);
    const chefForbidden = await chef.req('POST', '/admin/categories', { name: 'x' });
    check('chef cannot manage ingredients → 403', chefForbidden.status === 403);

    const c1 = await admin.req('POST', '/admin/categories', { name: `Smoke Extras ${stamp}`, minSelections: 0, maxSelections: 1 });
    check('admin creates a category → 201', c1.status === 201 && c1.json.data.slug.startsWith('smoke-extras'), JSON.stringify(c1.json));
    const dupe = await admin.req('POST', '/admin/categories', { name: `Smoke Extras ${stamp}` });
    check('duplicate category name → 409', dupe.status === 409);

    const bad = await admin.req('POST', '/admin/ingredients', { categoryId: c1.json.data.id, name: 'Bad', priceCents: -5, calories: 1, protein: 1, carbs: 1, fat: 1 });
    check('negative price rejected → 400', bad.status === 400 && bad.json.errors?.some((e) => e.field === 'priceCents'));
    const i1 = await admin.req('POST', '/admin/ingredients', {
      categoryId: c1.json.data.id, name: `Smoke pickles ${stamp}`, servingLabel: '20 g', priceCents: 250, calories: 4, protein: 0.1, carbs: 0.8, fat: 0, isActive: false,
    });
    check('admin creates an ingredient → 201', i1.status === 201 && i1.json.data.priceCents === 250);
    const upd = await admin.req('PUT', `/admin/ingredients/${i1.json.data.id}`, { ...i1.json.data, priceCents: 300 });
    check('admin updates ingredient price → 200', upd.status === 200 && upd.json.data.priceCents === 300);
    const publicCat = (await customer.req('GET', '/catalog')).json.data.categories.find((c) => c.id === c1.json.data.id);
    const adminCat = (await admin.req('GET', '/admin/catalog')).json.data.categories.find((c) => c.id === c1.json.data.id);
    check(
      'inactive ingredient hidden publicly, visible to admin',
      publicCat && publicCat.ingredients.length === 0 && adminCat.ingredients.length === 1,
    );
    const delCat = await admin.req('DELETE', `/admin/categories/${c1.json.data.id}`);
    check('cannot delete a category that still has ingredients → 409', delCat.status === 409);
    const delIng = await admin.req('DELETE', `/admin/ingredients/${i1.json.data.id}`);
    const delCat2 = await admin.req('DELETE', `/admin/categories/${c1.json.data.id}`);
    check('delete ingredient then category → 200', delIng.status === 200 && delCat2.status === 200);
    const notFound = await admin.req('PUT', '/admin/ingredients/not-a-uuid', {});
    check('malformed id → 404 (not 500)', notFound.status === 404);
  });

  // ───────────────────────────────────────────────────────────────────
  let smokeMeal;
  await section('Phase 3 — Menu & meal management', async () => {
    const meals = await customer.req('GET', '/meals');
    check('public menu lists seeded meals', meals.status === 200 && meals.json.data.length >= 6);
    const m = meals.json.data[0];
    const recomputed = m.ingredients.reduce((s, x) => s + x.ingredient.priceCents * x.quantity, 0);
    check('meal price = sum of its ingredients', m.totals.priceCents === recomputed);

    const noBase = await admin.req('POST', '/admin/meals', {
      name: 'No base meal', ingredients: [{ ingredientId: ing['Falafel'].id, quantity: 1 }],
    });
    check('meal breaking builder rules (no base) → 400', noBase.status === 400 && /base/i.test(JSON.stringify(noBase.json)));
    const created = await admin.req('POST', '/admin/meals', { name: `Smoke Bowl ${stamp}`, description: 'Test', ingredients: bowl });
    smokeMeal = created.json?.data;
    check('admin creates a meal → 201 with totals', created.status === 201 && smokeMeal.totals.priceCents === bowlPrice && smokeMeal.totals.calories === bowlKcal, JSON.stringify(created.json?.data?.totals));
    const got = await customer.req('GET', `/meals/${smokeMeal.id}`);
    check('meal readable publicly by id', got.status === 200 && got.json.data.name === smokeMeal.name);
    const edit = await admin.req('PUT', `/admin/meals/${smokeMeal.id}`, { name: smokeMeal.name, isFeatured: true, ingredients: bowl.slice(0, 3).concat([{ ingredientId: ing['Feta'].id, quantity: 1 }]) });
    check('admin edits meal recipe → 200', edit.status === 200 && edit.json.data.ingredients.some((x) => x.ingredient.name === 'Feta'));
    smokeMeal = edit.json.data;
    const chefMeal = await chef.req('POST', '/admin/meals', { name: 'x', ingredients: bowl });
    check('chef cannot manage meals → 403', chefMeal.status === 403);
  });

  // ───────────────────────────────────────────────────────────────────
  await section('Phase 4 — Custom Meal Builder (server quote)', async () => {
    const q = await customer.req('POST', '/builder/quote', { ingredients: bowl });
    check('quote returns exact price and calories', q.status === 200 && q.json.data.totals.priceCents === bowlPrice && q.json.data.totals.calories === bowlKcal && q.json.data.problems.length === 0, JSON.stringify(q.json?.data));
    const noProtein = await customer.req('POST', '/builder/quote', { ingredients: [{ ingredientId: ing['Quinoa'].id, quantity: 1 }] });
    check('missing required category reported', noProtein.json.data.problems.some((p) => /protein/i.test(p)));
    const tooMany = await customer.req('POST', '/builder/quote', {
      ingredients: [ing['White rice'], ing['Brown rice'], ing['Quinoa'], ing['Falafel']].map((x) => ({ ingredientId: x.id, quantity: 1 })),
    });
    check('category max (3 bases > 2) reported', tooMany.json.data.problems.some((p) => /at most 2 from Base/i.test(p)));
    const overMax = await customer.req('POST', '/builder/quote', { ingredients: [{ ingredientId: ing['Brown rice'].id, quantity: 9 }, { ingredientId: ing['Falafel'].id, quantity: 1 }] });
    check('per-ingredient max quantity reported', overMax.json.data.problems.some((p) => /at most 3 portions/i.test(p)));
    const dup = await customer.req('POST', '/builder/quote', { ingredients: [bowl[0], bowl[0]] });
    check('duplicate ingredient lines rejected → 400', dup.status === 400);
  });

  // ───────────────────────────────────────────────────────────────────
  // Sockets for Phase 7 are opened before checkout so they see live events.
  const chefSock = socketFor(chef);
  const custSock = socketFor(customer);
  const anonSock = socketFor(client());
  const [chefOk, custOk, anonOk] = await Promise.all([chefSock.ready, custSock.ready, anonSock.ready]);

  let order1;
  await section('Phase 5 — Cart & checkout', async () => {
    await customer.req('DELETE', '/cart');
    const chefCart = await chef.req('GET', '/cart');
    check('chef has no cart access → 403', chefCart.status === 403);

    const invalid = await customer.req('POST', '/cart/items', { ingredients: [{ ingredientId: ing['Cucumber'].id, quantity: 1 }] });
    check('invalid custom meal can’t be added → 400', invalid.status === 400);

    const add = await customer.req('POST', '/cart/items', { name: 'My bowl', ingredients: bowl, quantity: 2, notes: 'No onions' });
    const cart = add.json?.data;
    check('custom meal added (qty 2) → 201', add.status === 201 && cart.items.length === 1 && cart.items[0].quantity === 2);
    check('cart line = unit price × 2', cart.items[0].unit.priceCents === bowlPrice && cart.items[0].line.priceCents === bowlPrice * 2);
    check('tax uses restaurant settings (10%)', cart.taxRateBps === 1000 && cart.taxCents === Math.round(bowlPrice * 2 * 0.1) && cart.totalCents === cart.subtotalCents + cart.taxCents);

    const addMeal = await customer.req('POST', '/cart/items', {
      mealId: smokeMeal.id,
      ingredients: smokeMeal.ingredients.map((x) => ({ ingredientId: x.ingredient.id, quantity: x.quantity })),
    });
    check('menu meal added with its name', addMeal.status === 201 && addMeal.json.data.items[1].name === smokeMeal.name);
    const itemId = addMeal.json.data.items[1].id;
    const patched = await customer.req('PATCH', `/cart/items/${itemId}`, { quantity: 3 });
    check('update cart item quantity', patched.status === 200 && patched.json.data.items[1].quantity === 3);
    const removed = await customer.req('DELETE', `/cart/items/${itemId}`);
    check('remove cart item', removed.status === 200 && removed.json.data.items.length === 1);
    const other = await register('Smoke Other');
    const steal = await other.c.req('DELETE', `/cart/items/${cart.items[0].id}`);
    check('another customer cannot touch my cart item → 404', steal.status === 404);

    const chickenBefore = await stockOf('Grilled chicken breast');
    const ck = await customer.req('POST', '/orders', { notes: 'Ring the bell' });
    order1 = ck.json?.data;
    check('checkout → 201 PENDING order', ck.status === 201 && order1.status === 'PENDING' && order1.orderNumber > 0, JSON.stringify(ck.json));
    check('order totals snapshot match the cart', order1.subtotalCents === bowlPrice * 2 && order1.totalCents === cart.totalCents && order1.nutrition.calories === bowlKcal * 2);
    check('order stores ingredient snapshot', order1.items[0].ingredients.length === 4 && order1.items[0].notes === 'No onions');
    const afterCart = await customer.req('GET', '/cart');
    check('cart is emptied after checkout', afterCart.json.data.items.length === 0);
    check('stock decremented by exact portions (2 × 2 chicken)', (await stockOf('Grilled chicken breast')) === chickenBefore - 4);
    const empty = await customer.req('POST', '/orders', {});
    check('checkout with empty cart → 400', empty.status === 400);

    // Snapshot: later price changes don't alter the order.
    const rice = ing['Brown rice'];
    await admin.req('PUT', `/admin/ingredients/${rice.id}`, { ...rice, priceCents: rice.priceCents + 100 });
    const again = await customer.req('GET', `/orders/${order1.id}`);
    check('price change later does not alter past order', again.json.data.subtotalCents === order1.subtotalCents);
    await admin.req('PUT', `/admin/ingredients/${rice.id}`, { ...rice });
  });

  // ───────────────────────────────────────────────────────────────────
  await section('Phase 6 — Kitchen workflow', async () => {
    const board = await chef.req('GET', '/kitchen/orders');
    check('chef sees the order on the board', board.status === 200 && board.json.data.some((o) => o.id === order1.id));
    const custBoard = await customer.req('GET', '/kitchen/orders');
    check('customer cannot see the kitchen board → 403', custBoard.status === 403);
    const skip = await chef.req('PATCH', `/kitchen/orders/${order1.id}/status`, { status: 'READY' });
    check('illegal transition PENDING → READY → 409', skip.status === 409);
    const acc = await chef.req('PATCH', `/kitchen/orders/${order1.id}/status`, { status: 'ACCEPTED' });
    check('chef accepts → ACCEPTED', acc.status === 200 && acc.json.data.status === 'ACCEPTED');
    const lateCancel = await customer.req('POST', `/orders/${order1.id}/cancel`);
    check('customer can’t cancel after acceptance → 409', lateCancel.status === 409);
    const prep = await chef.req('PATCH', `/kitchen/orders/${order1.id}/status`, { status: 'PREPARING' });
    check('chef → PREPARING', prep.json?.data?.status === 'PREPARING');
    order1 = prep.json.data;
  });

  // ───────────────────────────────────────────────────────────────────
  await section('Phase 7 — Real-time (Socket.IO) & notifications', async () => {
    check('chef and customer sockets connect with session cookie', chefOk && custOk);
    check('anonymous socket is refused', anonOk === false);
    const created = await waitFor(chefSock.events, (e) => e.ev === 'order:created' && e.payload.id === order1.id);
    check('chef received order:created live', Boolean(created));
    const upd = await waitFor(custSock.events, (e) => e.ev === 'order:updated' && e.payload.status === 'PREPARING');
    check('customer received order:updated (PREPARING) live', Boolean(upd));
    const note = await waitFor(custSock.events, (e) => e.ev === 'notification:new' && /Preparing/.test(e.payload.title));
    check('customer received live notification', Boolean(note));
    const inv = await waitFor(custSock.events, (e) => e.ev === 'inventory:updated');
    check('stock changes broadcast live (inventory:updated)', Boolean(inv));

    const list = await customer.req('GET', '/notifications');
    check('notifications stored with unread count', list.status === 200 && list.json.data.unreadCount >= 3);
    const one = list.json.data.items[0];
    const read = await customer.req('POST', `/notifications/${one.id}/read`);
    check('mark one notification read', read.json.data.items.find((n) => n.id === one.id).readAt !== null);
    const all = await customer.req('POST', '/notifications/read-all');
    check('mark all read → unread 0', all.json.data.unreadCount === 0);
    const chefNotes = await chef.req('GET', '/notifications');
    check('chef got a NEW_ORDER notification', chefNotes.json.data.items.some((n) => n.type === 'NEW_ORDER' && n.data?.orderId === order1.id));
  });

  // ───────────────────────────────────────────────────────────────────
  await section('Phase 10 — Kitchen camera (expiring tokens, mock stream)', async () => {
    // End any session left from a previous run.
    const cur = await chef.req('GET', '/kitchen/camera/session');
    if (cur.json.data) await chef.req('POST', `/kitchen/camera/sessions/${cur.json.data.id}/end`);

    const offline = await customer.req('POST', '/camera/tokens', { orderId: order1.id });
    check('no live session → 409', offline.status === 409);
    const start = await chef.req('POST', '/kitchen/camera/sessions', { title: 'Line 1' });
    check('chef starts a live camera session', start.status === 201 && start.json.data.status === 'LIVE');
    const tok = await customer.req('POST', '/camera/tokens', { orderId: order1.id });
    check('customer gets a token for their PREPARING order', tok.status === 201 && tok.json.data.token.length > 30);
    const exp = new Date(tok.json.data.expiresAt).getTime() - Date.now();
    check('token expires in ~10 minutes', exp > 9 * 60_000 && exp <= 10 * 60_000 + 2000);
    const token = tok.json.data.token;
    const view = await customer.req('GET', '/camera/view', undefined, { headers: { 'x-camera-token': token } });
    check('valid token → view granted (mock stream)', view.status === 200 && view.json.data.stream.kind === 'mock');
    const wrong = await customer.req('GET', '/camera/view', undefined, { headers: { 'x-camera-token': 'nope' } });
    check('wrong token → 403', wrong.status === 403);
    const other = await register('Smoke Viewer');
    const stolen = await other.c.req('GET', '/camera/view', undefined, { headers: { 'x-camera-token': token } });
    check('token is bound to its owner → 403 for others', stolen.status === 403);
    const notMine = await other.c.req('POST', '/camera/tokens', { orderId: order1.id });
    check('cannot request camera for someone else’s order → 404', notMine.status === 404);
    const liveEvt = await waitFor(custSock.events, (e) => e.ev === 'camera:session' && e.payload.status === 'LIVE');
    check('camera:session LIVE broadcast', Boolean(liveEvt));

    const ready = await chef.req('PATCH', `/kitchen/orders/${order1.id}/status`, { status: 'READY' });
    check('chef → READY', ready.json?.data?.status === 'READY');
    const afterReady = await customer.req('GET', '/camera/view', undefined, { headers: { 'x-camera-token': token } });
    check('access ends when the order moves past preparing → 403', afterReady.status === 403);

    const done = await chef.req('PATCH', `/kitchen/orders/${order1.id}/status`, { status: 'COMPLETED' });
    check('chef → COMPLETED with full history', done.json?.data?.status === 'COMPLETED' && done.json.data.history.length === 5);

    const end = await chef.req('POST', `/kitchen/camera/sessions/${start.json.data.id}/end`);
    check('chef ends the session', end.status === 200 && end.json.data.status === 'ENDED');
  });

  // ───────────────────────────────────────────────────────────────────
  await section('Phase 8 — Order history, saved meals, reorder', async () => {
    const hist = await customer.req('GET', '/orders?page=1&pageSize=5');
    check('order history lists my orders', hist.status === 200 && hist.json.data.items.some((o) => o.id === order1.id) && hist.json.data.total >= 1);
    const other = await register('Smoke Snoop');
    const peek = await other.c.req('GET', `/orders/${order1.id}`);
    check('other customers can’t read my order → 404', peek.status === 404);

    const re = await customer.req('POST', `/orders/${order1.id}/reorder`);
    check('reorder copies items into the cart', re.status === 200 && re.json.data.added === 1 && re.json.data.cart.items[0].quantity === 2);
    await customer.req('DELETE', '/cart');

    const saveBad = await customer.req('POST', '/saved-meals', { name: '', ingredients: bowl });
    check('saved meal needs a name → 400', saveBad.status === 400);
    const save = await customer.req('POST', '/saved-meals', { name: 'Gym bowl', ingredients: bowl });
    check('save a custom meal → 201', save.status === 201 && save.json.data.totals.priceCents === bowlPrice);
    const list = await customer.req('GET', '/saved-meals');
    check('saved meals listed', list.json.data.some((m) => m.id === save.json.data.id));
    const toCart = await customer.req('POST', `/saved-meals/${save.json.data.id}/add-to-cart`, { quantity: 1 });
    check('saved meal → cart', toCart.status === 201 && toCart.json.data.items[0].name === 'Gym bowl');
    const otherDel = await other.c.req('DELETE', `/saved-meals/${save.json.data.id}`);
    check('others can’t delete my saved meal → 404', otherDel.status === 404);
    const del = await customer.req('DELETE', `/saved-meals/${save.json.data.id}`);
    check('delete saved meal', del.status === 200);
    await customer.req('DELETE', '/cart');

    const dash = await customer.req('GET', '/customer/dashboard');
    check('customer dashboard shows real order count', dash.status === 200 && dash.json.data.orderCount >= 1);
  });

  // ───────────────────────────────────────────────────────────────────
  await section('Phase 9 — Inventory & availability', async () => {
    const custInv = await customer.req('GET', '/kitchen/inventory');
    check('customer cannot manage inventory → 403', custInv.status === 403);
    await setStock('Grilled salmon', 1, { lowStockThreshold: 0 });
    const salmonLine = [{ ingredientId: ing['Quinoa'].id, quantity: 1 }, { ingredientId: ing['Grilled salmon'].id, quantity: 2 }];
    const tooMuch = await customer.req('POST', '/cart/items', { ingredients: salmonLine });
    check('can’t add more portions than in stock → 409', tooMuch.status === 409);
    const okOne = await customer.req('POST', '/cart/items', { ingredients: [salmonLine[0], { ...salmonLine[1], quantity: 1 }] });
    check('1 portion available → added', okOne.status === 201);

    await chef.req('PATCH', `/kitchen/inventory/${ing['Grilled salmon'].id}`, { isAvailable: false });
    const blocked = await customer.req('GET', '/cart');
    check('chef marks unavailable → cart blocked', blocked.json.data.canCheckout === false && blocked.json.data.items[0].issues.length > 0);
    const ck = await customer.req('POST', '/orders', {});
    check('checkout refused while unavailable → 409', ck.status === 409);
    const pubCat = (await customer.req('GET', '/catalog')).json.data.categories.flatMap((c) => c.ingredients).find((i) => i.name === 'Grilled salmon');
    check('catalog shows it as not orderable', pubCat.canOrder === false);
    await chef.req('PATCH', `/kitchen/inventory/${ing['Grilled salmon'].id}`, { isAvailable: true });
    await customer.req('DELETE', '/cart');

    // Race: two customers, one portion left, simultaneous checkout.
    const a = await register('Racer A');
    const b = await register('Racer B');
    const line = { ingredients: [salmonLine[0], { ...salmonLine[1], quantity: 1 }] };
    await a.c.req('POST', '/cart/items', line);
    await b.c.req('POST', '/cart/items', line);
    const [ra, rb] = await Promise.all([a.c.req('POST', '/orders', {}), b.c.req('POST', '/orders', {})]);
    const statuses = [ra.status, rb.status].sort();
    check('race for the last portion: exactly one order wins', statuses[0] === 201 && statuses[1] === 409, statuses.join(','));
    check('stock never goes negative', (await stockOf('Grilled salmon')) === 0);
    const sold = (await customer.req('GET', '/catalog')).json.data.categories.flatMap((c) => c.ingredients).find((i) => i.name === 'Grilled salmon');
    check('sold-out ingredient shows stock 0', sold.stock === 0 && sold.canOrder === false);

    // Cancellation restores stock.
    const winner = ra.status === 201 ? { c: a.c, order: ra.json.data } : { c: b.c, order: rb.json.data };
    const cancel = await winner.c.req('POST', `/orders/${winner.order.id}/cancel`);
    check('customer cancels a PENDING order', cancel.status === 200 && cancel.json.data.status === 'CANCELLED');
    check('cancelling puts stock back', (await stockOf('Grilled salmon')) === 1);

    // Rejection restores stock too + low-stock alert.
    await setStock('Grilled salmon', 6, { lowStockThreshold: 5 });
    await winner.c.req('POST', '/cart/items', line);
    const o2 = await winner.c.req('POST', '/orders', {});
    const low = await waitFor(chefSock.events, (e) => e.ev === 'notification:new' && e.payload.type === 'LOW_STOCK');
    check('crossing the low-stock threshold alerts the kitchen', Boolean(low));
    const rej = await chef.req('PATCH', `/kitchen/orders/${o2.json.data.id}/status`, { status: 'REJECTED', note: 'Out of salmon' });
    check('chef rejects with a note', rej.json?.data?.status === 'REJECTED' && rej.json.data.history.at(-1).note === 'Out of salmon');
    check('rejecting puts stock back', (await stockOf('Grilled salmon')) === 6);

    const adjust = await chef.req('PATCH', `/kitchen/inventory/${ing['Grilled salmon'].id}`, { adjustBy: -2 });
    check('relative stock adjustment', adjust.json.data.find((r) => r.name === 'Grilled salmon').quantityAvailable === 4);
  });

  // ───────────────────────────────────────────────────────────────────
  await section('Phase 11 — Analytics, audit logs, settings, users', async () => {
    const forbidden = await chef.req('GET', '/admin/analytics');
    check('chef cannot see analytics → 403', forbidden.status === 403);
    const badRange = await admin.req('GET', '/admin/analytics?days=5');
    check('invalid range → 400', badRange.status === 400);
    const an = await admin.req('GET', '/admin/analytics?days=7');
    const a = an.json?.data;
    check('analytics responds', an.status === 200 && a.daily.length === 7);

    // Cross-check revenue against the raw order list.
    let page = 1, all = [];
    for (;;) {
      const r = await admin.req('GET', `/admin/orders?page=${page}&pageSize=50`);
      all = all.concat(r.json.data.items);
      if (all.length >= r.json.data.total) break;
      page++;
    }
    const since = Date.parse(a.daily[0].date + 'T00:00:00Z');
    const counted = all.filter((o) => Date.parse(o.createdAt) >= since && !['CANCELLED', 'REJECTED'].includes(o.status));
    const expected = counted.reduce((s, o) => s + o.totalCents, 0);
    check('revenue equals the sum of non-cancelled orders', a.revenueCents === expected, `${a.revenueCents} vs ${expected}`);
    check('daily series sums to the same revenue', a.daily.reduce((s, d) => s + d.revenueCents, 0) === expected);
    check('order count + average are consistent', a.orderCount === counted.length && a.averageOrderCents === Math.round(expected / Math.max(1, counted.length)));
    check('popular ingredients include chicken', a.popularIngredients.some((p) => p.name === 'Grilled chicken breast'));
    check('cancelled/rejected counted by status', a.ordersByStatus.CANCELLED >= 1 && a.ordersByStatus.REJECTED >= 1);

    const audit = await admin.req('GET', '/admin/audit-logs?pageSize=100');
    const actions = new Set(audit.json.data.items.map((x) => x.action));
    for (const act of ['order.create', 'order.status_change', 'order.cancel', 'inventory.update', 'meal.create', 'ingredient.update', 'camera.session_start', 'auth.login']) {
      check(`audit log records ${act}`, actions.has(act));
    }
    const failedLogin = await client().req('POST', '/auth/login', { email: 'admin@example.com', password: 'Wrong#Pass1' });
    const audit2 = await admin.req('GET', '/admin/audit-logs?action=auth.login_failed&pageSize=5');
    check('failed logins are audited', failedLogin.status === 401 && audit2.json.data.items.length >= 1);
    const chefAudit = await chef.req('GET', '/admin/audit-logs');
    check('chef cannot read audit logs → 403', chefAudit.status === 403);

    const s = (await admin.req('GET', '/admin/settings')).json.data;
    await admin.req('PUT', '/admin/settings', { ...s, isAcceptingOrders: false });
    await customer.req('POST', '/cart/items', { ingredients: bowl });
    const closed = await customer.req('POST', '/orders', {});
    check('closed kitchen refuses orders → 409', closed.status === 409);
    await admin.req('PUT', '/admin/settings', s);
    await customer.req('DELETE', '/cart');
    const badCurrency = await admin.req('PUT', '/admin/settings', { ...s, currency: 'dirhams' });
    check('settings validated → 400', badCurrency.status === 400);

    const recruit = await register('Smoke Recruit');
    const kitchenBefore = await recruit.c.req('GET', '/kitchen/orders');
    const promote = await admin.req('PATCH', `/admin/users/${recruit.user.id}/role`, { role: 'CHEF' });
    const kitchenAfter = await recruit.c.req('GET', '/kitchen/orders');
    check('admin promotes a customer to CHEF (takes effect immediately)', kitchenBefore.status === 403 && promote.status === 200 && kitchenAfter.status === 200);
    const adminSelf = (await admin.req('GET', '/auth/me')).json.data.user;
    const self = await admin.req('PATCH', `/admin/users/${adminSelf.id}/role`, { role: 'CUSTOMER' });
    check('admin cannot change own role → 400', self.status === 400);
  });

  // Cleanup: sockets, test meal, original stock levels.
  for (const s of [chefSock, custSock, anonSock]) s.socket.close();
  if (smokeMeal) await admin.req('DELETE', `/admin/meals/${smokeMeal.id}`);
  for (const row of originalInventory) {
    await chef.req('PATCH', `/kitchen/inventory/${row.ingredientId}`, {
      quantityAvailable: row.quantityAvailable,
      lowStockThreshold: row.lowStockThreshold,
      isAvailable: row.isAvailable,
    });
  }
}
