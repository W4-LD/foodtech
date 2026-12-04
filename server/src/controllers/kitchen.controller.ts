import type { Request, Response } from 'express';
import { inventoryUpdateSchema, startCameraSessionSchema, updateOrderStatusSchema } from '@foodtech/shared';
import { auditService } from '../services/audit.service';
import { cameraService } from '../services/camera.service';
import { inventoryService } from '../services/inventory.service';
import { orderService } from '../services/order.service';
import { actorOf, idParam } from '../utils/params';
import { sendSuccess } from '../utils/response';

/** Chef + admin endpoints: order board (6), inventory (9), camera (10). */
export const kitchenController = {
  async board(_req: Request, res: Response) {
    return sendSuccess(res, await orderService.kitchenBoard());
  },

  async order(req: Request, res: Response) {
    const user = req.auth!.user;
    return sendSuccess(res, await orderService.getForViewer(idParam(req), { id: user.id, role: user.role }));
  },

  async updateStatus(req: Request, res: Response) {
    const { status, note } = updateOrderStatusSchema.parse(req.body ?? {});
    const user = req.auth!.user;
    const order = await orderService.changeStatus(idParam(req), status, { id: user.id, role: user.role, ipAddress: req.ip }, note);
    return sendSuccess(res, order);
  },

  async inventory(_req: Request, res: Response) {
    return sendSuccess(res, await inventoryService.list());
  },

  async updateInventory(req: Request, res: Response) {
    const ingredientId = idParam(req, 'ingredientId');
    const data = inventoryUpdateSchema.parse(req.body ?? {});
    const { before, rows } = await inventoryService.update(ingredientId, data);
    await auditService.log({ ...actorOf(req), action: 'inventory.update', entityType: 'ingredient', entityId: ingredientId, metadata: { before, change: data } });
    return sendSuccess(res, rows);
  },

  async cameraCurrent(_req: Request, res: Response) {
    return sendSuccess(res, await cameraService.current());
  },

  async cameraStart(req: Request, res: Response) {
    const { title } = startCameraSessionSchema.parse(req.body ?? {});
    const session = await cameraService.start(req.auth!.user.id, title);
    await auditService.log({ ...actorOf(req), action: 'camera.session_start', entityType: 'kitchen_session', entityId: session.id });
    return sendSuccess(res, session, 201);
  },

  async cameraEnd(req: Request, res: Response) {
    const id = idParam(req);
    const session = await cameraService.end(id);
    await auditService.log({ ...actorOf(req), action: 'camera.session_end', entityType: 'kitchen_session', entityId: id });
    return sendSuccess(res, session);
  },
};
