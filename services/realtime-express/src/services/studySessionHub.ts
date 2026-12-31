import { EventEmitter } from 'node:events';

export interface StudySessionEvent {
  roomId: string;
  eventType: string;
  payload: Record<string, unknown>;
  correlationId: string;
  occurredAt: string;
}

export class StudySessionHub {
  private readonly emitter = new EventEmitter();

  constructor() {
    this.emitter.setMaxListeners(200);
  }

  publish(event: StudySessionEvent): void {
    this.emitter.emit(`room:${event.roomId}`, event);
  }

  subscribe(roomId: string, listener: (event: StudySessionEvent) => void): () => void {
    const channel = `room:${roomId}`;
    this.emitter.on(channel, listener);
    return () => {
      this.emitter.off(channel, listener);
    };
  }
}
