import { createApp } from './app.js';

const { app, config } = createApp();

const server = app.listen(config.PORT, '127.0.0.1', () => {
  console.log(
    JSON.stringify({
      service: 'codequest-realtime-express',
      event: 'started',
      url: `http://127.0.0.1:${config.PORT}`,
    }),
  );
});

function shutdown(signal: string): void {
  console.log(JSON.stringify({ service: 'codequest-realtime-express', event: 'shutting_down', signal }));
  server.close(() => {
    process.exit(0);
  });
  setTimeout(() => process.exit(1), 5000).unref();
}

process.on('SIGINT', () => shutdown('SIGINT'));
process.on('SIGTERM', () => shutdown('SIGTERM'));
