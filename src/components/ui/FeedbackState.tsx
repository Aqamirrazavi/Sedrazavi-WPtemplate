import React, { useId } from 'react';
import { AlertCircle, CheckCircle2, Info, LoaderCircle, type LucideIcon } from 'lucide-react';

export type FeedbackStatus = 'loading' | 'empty' | 'error' | 'warning' | 'success';

interface FeedbackStateProps {
  status: FeedbackStatus;
  title: string;
  description?: string;
  action?: React.ReactNode;
  className?: string;
  compact?: boolean;
}

const STATUS_PRESENTATION: Record<FeedbackStatus, { Icon: LucideIcon; classes: string }> = {
  loading: {
    Icon: LoaderCircle,
    classes: 'border-blue-200 bg-blue-50 text-blue-950 dark:border-blue-800 dark:bg-blue-950/30 dark:text-blue-100',
  },
  empty: {
    Icon: Info,
    classes: 'border-slate-200 bg-slate-50 text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100',
  },
  error: {
    Icon: AlertCircle,
    classes: 'border-rose-300 bg-rose-50 text-rose-950 dark:border-rose-800 dark:bg-rose-950/30 dark:text-rose-100',
  },
  warning: {
    Icon: AlertCircle,
    classes: 'border-amber-300 bg-amber-50 text-amber-950 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-100',
  },
  success: {
    Icon: CheckCircle2,
    classes: 'border-emerald-300 bg-emerald-50 text-emerald-950 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-100',
  },
};

export const FeedbackState: React.FC<FeedbackStateProps> = ({
  status,
  title,
  description,
  action,
  className = '',
  compact = false,
}) => {
  const titleId = useId();
  const descriptionId = useId();
  const { Icon, classes } = STATUS_PRESENTATION[status];
  const role = status === 'error' ? 'alert' : 'status';

  return (
    <section
      className={`flex gap-4 rounded-2xl border text-right ${compact ? 'p-4' : 'p-6'} ${classes} ${className}`}
      dir="rtl"
      role={role}
      aria-live={status === 'error' ? 'assertive' : 'polite'}
      aria-labelledby={titleId}
      aria-describedby={description ? descriptionId : undefined}
      data-feedback-status={status}
    >
      <Icon className={`mt-0.5 h-6 w-6 shrink-0 ${status === 'loading' ? 'animate-spin motion-reduce:animate-none' : ''}`} aria-hidden="true" />
      <div className="min-w-0 flex-1">
        <h3 id={titleId} className="font-bold leading-7">{title}</h3>
        {description && <p id={descriptionId} className="mt-1 text-sm leading-7 opacity-90">{description}</p>}
        {action && <div className="mt-4 flex flex-wrap gap-2">{action}</div>}
      </div>
    </section>
  );
};
