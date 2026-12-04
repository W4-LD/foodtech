import type { Request, Response } from 'express';
import { cameraTokenRequestSchema, checkoutSchema, orderListQuerySchema } from '@foodtech/shared';
import { auditService } from '../services/audit.service';
import { cameraService } from '../services/camera.service';
import { orderService } from '../services/order.service';
import { actorOf, idParam } from '../utils/params';
import { sendSuccess } from '../utils/response';

/** Customer-facing order endpoints (Phases 5 and 8) plus camera access (Phase 10). */
export const orderController = {
  async checkout(req: Request, res: Response) {
    const { notes } = checkoutSchema.parse(req.body ?? {});
    const order = await orderService.checkout(req.auth!.user.id, notes, req.ip);
    return sendSuccess(res, order, 201, 'Order placed');
  },

  async list(req: Request, res: Response) {
    const q = orderListQuerySchema.parse(req.query);
    return sendSuccess(res, await orderService.listForUser(req.auth!.user.id, q.page, q.pageSize, q.status));
  },

  async get(req: Request, res: Response) {
    const user = req.auth!.user;
    return sendSuccess(res, await orderService.getForViewer(idParam(req), { id: user.id, role: user.role }));
  },

  async cancel(req: Request, res: Response) {
    const user = req.auth!.user;
    const order = await orderService.changeStatus(idParam(req), 'CANCELLED', { id: user.id, role: 'CUSTOMER', ipAddress: req.ip });
    return sendSuccess(res, order, 200, 'Order cancelled');
  },

  async reorder(req: Request, res: Response) {
    return sendSuccess(res, await orderService.reorder(idParam(req), req.auth!.user.id));
  },

  async cameraToken(req: Request, res: Response) {
    const { orderId } = cameraTokenRequestSchema.parse(req.body ?? {});
    const payload = await cameraService.issueToken(req.auth!.user.id, orderId);
    await auditService.log({ ...actorOf(req), action: 'camera.token_issue', entityType: 'order', entityId: orderId, metadata: { expiresAt: payload.expiresAt } });
    return sendSuccess(res, payload, 201);
  },

  /** The token travels in a header (never in the URL / server logs). */
  async cameraView(req: Request, res: Response) {
    const token = req.get('x-camera-token') ?? '';
    return sendSuccess(res, await cameraService.view(req.auth!.user.id, token.slice(0, 200)));
  },
};
