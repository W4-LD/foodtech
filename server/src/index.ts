import { env } from './config/env';
import { createApp } from './app';
import { initRealtime } from './realtime/socket';
import { cameraService } from './services/camera.service';
import { sessionService } from './services/session.service';
import { prisma } from './utils/prisma';

const PURGE_INTERVAL_MS = 60 * 60 * 1000;

async function main() {
  await prisma.$connect();

  const app = createApp();
  const server = app.listen(env.PORT, () => {
    console.log(`🍽️  FoodTech API listening on http://localhost:${env.PORT} (${env.NODE_ENV})`);
  });

  // Phase 7: Socket.IO shares the HTTP server and port.
  const io = initRealtime(server);

  const purgeTimer = setInterval(() => {
    sessionService.purgeAllExpired().catch((err) => console.error('[sessions] purge failed', err));
    cameraService.purgeExpired().catch((err) => console.error('[camera] purge failed', err));
  }, PURGE_INTERVAL_MS);
  purgeTimer.unref();

  const shutdown = (signal: string) => {
    console.log(`\n${signal} received, shutting down...`);
    clearInterval(purgeTimer);
    io.close();
    server.close(async () => {
      await prisma.$disconnect();
      process.exit(0);
    });
    setTimeout(() => process.exit(1), 10_000).unref();
  };
  process.on('SIGINT', () => shutdown('SIGINT'));
  process.on('SIGTERM', () => shutdown('SIGTERM'));
}

main().catch(async (err) => {
  console.error('Failed to start server:', err);
  await prisma.$disconnect();
  process.exit(1);
});
