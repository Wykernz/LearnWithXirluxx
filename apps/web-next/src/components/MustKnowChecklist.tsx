'use client';

import { useState } from 'react';
import type { MustKnowModule } from '@/lib/must-know-topics';

export function MustKnowChecklist({ moduleData }: { moduleData: MustKnowModule }) {
  const [checked, setChecked] = useState<Record<number, boolean>>({});

  function toggle(index: number) {
    setChecked((prev) => ({ ...prev, [index]: !prev[index] }));
  }

  const completedCount = Object.values(checked).filter(Boolean).length;

  return (
    <section className="rounded-3xl border border-zinc-200 bg-white p-5 space-y-3">
      <div className="flex items-center justify-between gap-2">
        <div>
          <h3 className="text-sm font-bold text-zinc-900">{moduleData.title}</h3>
          <p className="text-xs text-zinc-500">Service port: {moduleData.port}</p>
        </div>
        <span className="rounded-full bg-[#D5E4E0] px-2.5 py-1 text-xs font-semibold text-zinc-900">
          {completedCount}/{moduleData.items.length}
        </span>
      </div>

      <ul className="space-y-2">
        {moduleData.items.map((item, idx) => (
          <li key={item}>
            <label className="flex cursor-pointer items-start gap-2.5 rounded-2xl bg-zinc-50 px-3 py-2 text-xs text-zinc-700 hover:bg-zinc-100">
              <input
                type="checkbox"
                checked={Boolean(checked[idx])}
                onChange={() => toggle(idx)}
                className="mt-0.5 h-4 w-4 accent-zinc-900"
              />
              <span className={checked[idx] ? 'line-through text-zinc-400' : ''}>{item}</span>
            </label>
          </li>
        ))}
      </ul>
    </section>
  );
}
