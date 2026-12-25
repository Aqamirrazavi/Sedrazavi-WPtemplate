import React from 'react';
import type { LucideIcon } from 'lucide-react';

interface StatCardProps {
  label: string;
  value: string | number;
  icon: LucideIcon;
  description?: string;
}

export const StatCard: React.FC<StatCardProps> = ({ label, value, icon: Icon, description }) => (
  <article className="flex min-h-32 items-start justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-right shadow-sm dark:border-slate-700 dark:bg-slate-900" dir="rtl">
    <div className="min-w-0">
      <h3 className="text-sm font-medium leading-6 text-slate-600 dark:text-slate-300">{label}</h3>
      <p className="mt-3 text-3xl font-extrabold tabular-nums text-slate-950 dark:text-white">{value}</p>
      {description && <p className="mt-1 text-xs leading-5 text-slate-500 dark:text-slate-400">{description}</p>}
    </div>
    <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300">
      <Icon className="h-5 w-5" aria-hidden="true" />
    </span>
  </article>
);
