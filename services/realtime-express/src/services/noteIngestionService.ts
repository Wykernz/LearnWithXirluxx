export interface IngestNoteInput {
  userId: number;
  lessonId?: number | null;
  idempotencyKey: string;
  title: string;
  sourceType: 'markdown' | 'text' | 'webhook';
  contentText: string;
}

export interface IngestedNoteRecord {
  id: number;
  user_id: number;
  lesson_id: number | null;
  idempotency_key: string;
  title: string;
  source_type: string;
  word_count: number;
  summary_md: string;
  status: string;
  duplicate: boolean;
}

export interface NoteRepository {
  findByIdempotencyKey(key: string): Promise<IngestedNoteRecord | null>;
  save(input: IngestNoteInput, wordCount: number, summaryMd: string): Promise<IngestedNoteRecord>;
}

export class InMemoryNoteRepository implements NoteRepository {
  private readonly byKey = new Map<string, IngestedNoteRecord>();
  private nextId = 1;

  async findByIdempotencyKey(key: string): Promise<IngestedNoteRecord | null> {
    const existing = this.byKey.get(key);
    return existing ? { ...existing, duplicate: true } : null;
  }

  async save(input: IngestNoteInput, wordCount: number, summaryMd: string): Promise<IngestedNoteRecord> {
    const record: IngestedNoteRecord = {
      id: this.nextId++,
      user_id: input.userId,
      lesson_id: input.lessonId ?? null,
      idempotency_key: input.idempotencyKey,
      title: input.title,
      source_type: input.sourceType,
      word_count: wordCount,
      summary_md: summaryMd,
      status: 'processed',
      duplicate: false,
    };
    this.byKey.set(input.idempotencyKey, record);
    return record;
  }
}

export class NoteIngestionService {
  constructor(private readonly repository: NoteRepository) {}

  async ingest(input: IngestNoteInput): Promise<IngestedNoteRecord> {
    const existing = await this.repository.findByIdempotencyKey(input.idempotencyKey);
    if (existing) {
      return existing;
    }

    const cleaned = input.contentText.trim();
    const wordCount = cleaned ? cleaned.split(/\s+/).length : 0;
    const preview = cleaned.slice(0, 200) + (cleaned.length > 200 ? '...' : '');
    const summaryMd = `**${input.title}** (${wordCount} words)\n\n${preview}`;

    return this.repository.save(input, wordCount, summaryMd);
  }
}
