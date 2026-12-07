/// <reference types="vite/client" />
import React, { useMemo, useState } from 'react';
import { X, Search, Download, FileJson, Layers, Eye, Copy, CheckCircle2 } from 'lucide-react';

interface ElementorNode {
  elType?: string;
  widgetType?: string;
  elements?: ElementorNode[];
  settings?: Record<string, unknown>;
}

interface ElementorTemplate {
  title?: string;
  type?: string;
  version?: string;
  content?: ElementorNode[];
  [key: string]: unknown;
}

interface TemplateItem {
  slug: string;
  title: string;
  type: string;
  version: string;
  data: ElementorTemplate;
  widgetTypes: string[];
  elementCount: number;
}

interface SedRazaviLibraryModalProps {
  isOpen: boolean;
  onClose: () => void;
}

// Import the real, version-controlled Elementor JSON files. No hard-coded demo packages.
const templateFiles = import.meta.glob<ElementorTemplate>(
  '../../../elementor-addon-suite/templates/**/*.json',
  { eager: true, import: 'default' }
);

function inspectElements(nodes: ElementorNode[] = []): { widgetTypes: string[]; elementCount: number } {
  const widgets = new Set<string>();
  let elementCount = 0;
  const visit = (items: ElementorNode[]) => {
    items.forEach((node) => {
      if (!node || typeof node !== 'object') return;
      elementCount += 1;
      if (node.elType === 'widget' && node.widgetType) widgets.add(node.widgetType);
      if (Array.isArray(node.elements)) visit(node.elements);
    });
  };
  visit(nodes);
  return { widgetTypes: [...widgets].sort(), elementCount };
}

const TEMPLATE_ITEMS: TemplateItem[] = Object.entries(templateFiles)
  .map(([path, data]) => {
    const slug = path.split('/').pop()?.replace(/\.json$/i, '') || path;
    const stats = inspectElements(Array.isArray(data.content) ? data.content : []);
    return {
      slug,
      title: typeof data.title === 'string' ? data.title : slug,
      type: typeof data.type === 'string' ? data.type : 'section',
      version: typeof data.version === 'string' ? data.version : '—',
      data,
      ...stats,
    };
  })
  .sort((a, b) => a.title.localeCompare(b.title, 'fa'));

const typeLabel: Record<string, string> = {
  page: 'صفحه کامل',
  container: 'سکشن / کانتینر',
  section: 'سکشن',
  header: 'هدر',
  footer: 'فوتر',
  popup: 'پاپ‌آپ',
  archive: 'آرشیو',
  'single-post': 'صفحه نوشته',
  product: 'صفحه محصول',
};

export const SedRazaviLibraryModal: React.FC<SedRazaviLibraryModalProps> = ({ isOpen, onClose }) => {
  const [searchQuery, setSearchQuery] = useState('');
  const [selectedType, setSelectedType] = useState('all');
  const [selectedSlug, setSelectedSlug] = useState<string | null>(TEMPLATE_ITEMS[0]?.slug ?? null);
  const [copied, setCopied] = useState(false);

  const filteredTemplates = useMemo(() => {
    const query = searchQuery.trim().toLocaleLowerCase();
    return TEMPLATE_ITEMS.filter((item) => {
      if (selectedType !== 'all' && item.type !== selectedType) return false;
      if (!query) return true;
      return item.title.toLocaleLowerCase().includes(query)
        || item.slug.toLocaleLowerCase().includes(query)
        || item.widgetTypes.some((widget) => widget.toLocaleLowerCase().includes(query));
    });
  }, [searchQuery, selectedType]);

  const selectedTemplate = TEMPLATE_ITEMS.find((item) => item.slug === selectedSlug) ?? filteredTemplates[0] ?? null;

  if (!isOpen) return null;

  const downloadTemplate = (item: TemplateItem) => {
    const blob = new Blob([JSON.stringify(item.data, null, 2)], { type: 'application/json;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement('a');
    anchor.href = url;
    anchor.download = item.slug + '.json';
    document.body.appendChild(anchor);
    anchor.click();
    anchor.remove();
    URL.revokeObjectURL(url);
  };

  const copyTemplate = async (item: TemplateItem) => {
    try {
      await navigator.clipboard.writeText(JSON.stringify(item.data, null, 2));
      setCopied(true);
      window.setTimeout(() => setCopied(false), 1800);
    } catch {
      setCopied(false);
    }
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6 bg-slate-950/85 backdrop-blur-md overflow-y-auto">
      <section className="relative w-full max-w-7xl bg-slate-950 border border-slate-800 rounded-3xl shadow-2xl text-white my-4 max-h-[94vh] flex flex-col" dir="rtl" aria-label="کتابخانه قالب‌های Elementor">
        <header className="flex items-center justify-between gap-4 p-5 sm:p-6 border-b border-slate-800">
          <div className="flex items-center gap-3 min-w-0">
            <div className="w-11 h-11 rounded-2xl bg-indigo-500/15 border border-indigo-400/20 flex items-center justify-center">
              <Layers className="w-5 h-5 text-indigo-300" />
            </div>
            <div className="min-w-0">
              <h2 className="text-lg sm:text-xl font-black">کتابخانه واقعی قالب‌های Elementor</h2>
              <p className="text-xs text-slate-400 mt-1">فهرست مستقیم از فایل‌های JSON موجود در مخزن پروژه؛ بدون دادهٔ نمونه یا ادعای نصب غیرواقعی</p>
            </div>
          </div>
          <button type="button" onClick={onClose} aria-label="بستن" className="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300">
            <X className="w-5 h-5" />
          </button>
        </header>

        <div className="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_minmax(320px,0.9fr)] gap-0 min-h-0 flex-1">
          <div className="p-4 sm:p-5 border-b lg:border-b-0 lg:border-l border-slate-800 min-h-0 flex flex-col">
            <div className="flex flex-col sm:flex-row gap-2 mb-4">
              <div className="relative flex-1">
                <Search className="w-4 h-4 text-slate-500 absolute right-3 top-3" />
                <input value={searchQuery} onChange={(e) => setSearchQuery(e.target.value)} placeholder="جستجو بر اساس نام، شناسه یا ویجت..." className="w-full bg-slate-900 border border-slate-800 rounded-xl pr-9 pl-3 py-2.5 text-sm outline-none focus:border-indigo-500" />
              </div>
              <select value={selectedType} onChange={(e) => setSelectedType(e.target.value)} className="bg-slate-900 border border-slate-800 rounded-xl px-3 py-2.5 text-sm text-slate-200">
                <option value="all">همه انواع</option>
                {[...new Set(TEMPLATE_ITEMS.map((item) => item.type))].sort().map((type) => <option key={type} value={type}>{typeLabel[type] ?? type}</option>)}
              </select>
            </div>

            <div className="flex items-center justify-between text-xs text-slate-400 mb-3">
              <span>{filteredTemplates.length} قالب از {TEMPLATE_ITEMS.length} فایل واقعی</span>
              <span>مرتب‌سازی الفبایی</span>
            </div>

            <div className="overflow-y-auto min-h-0 space-y-2 pr-0.5">
              {filteredTemplates.map((item) => {
                const active = selectedTemplate?.slug === item.slug;
                return (
                  <button key={item.slug} type="button" onClick={() => setSelectedSlug(item.slug)} className={`w-full text-right p-3.5 rounded-2xl border transition-colors ${active ? 'bg-indigo-500/10 border-indigo-400/50' : 'bg-slate-900/70 border-slate-800 hover:border-slate-600'}`}>
                    <div className="flex items-start justify-between gap-3">
                      <div className="min-w-0">
                        <div className="font-bold text-sm leading-6">{item.title}</div>
                        <div className="text-[11px] text-slate-500 font-mono mt-1" dir="ltr">{item.slug}</div>
                      </div>
                      <span className="shrink-0 text-[10px] rounded-lg bg-slate-800 px-2 py-1 text-slate-300">{typeLabel[item.type] ?? item.type}</span>
                    </div>
                    <div className="flex gap-3 mt-3 text-[11px] text-slate-400">
                      <span>{item.elementCount} المان</span>
                      <span>{item.widgetTypes.length} نوع ویجت</span>
                      <span>نسخه {item.version}</span>
                    </div>
                  </button>
                );
              })}
              {filteredTemplates.length === 0 && <div className="text-center text-sm text-slate-500 py-12">قالبی با این جستجو پیدا نشد.</div>}
            </div>
          </div>

          <div className="p-4 sm:p-6 overflow-y-auto min-h-0">
            {selectedTemplate ? (
              <div className="space-y-5">
                <div className="rounded-2xl border border-slate-800 bg-gradient-to-br from-slate-900 to-slate-950 p-5">
                  <div className="flex items-center gap-2 text-indigo-300 text-xs font-bold mb-3"><Eye className="w-4 h-4" /> جزئیات و پیش‌نمایش ساختاری</div>
                  <h3 className="text-base font-black leading-7">{selectedTemplate.title}</h3>
                  <p className="text-xs text-slate-500 font-mono mt-2 break-all" dir="ltr">{selectedTemplate.slug}.json</p>
                  <div className="grid grid-cols-3 gap-2 mt-5">
                    <div className="bg-slate-950 rounded-xl p-3 text-center"><div className="text-xl font-black">{selectedTemplate.elementCount}</div><div className="text-[10px] text-slate-500 mt-1">المان</div></div>
                    <div className="bg-slate-950 rounded-xl p-3 text-center"><div className="text-xl font-black">{selectedTemplate.widgetTypes.length}</div><div className="text-[10px] text-slate-500 mt-1">نوع ویجت</div></div>
                    <div className="bg-slate-950 rounded-xl p-3 text-center"><div className="text-xl font-black">{selectedTemplate.version}</div><div className="text-[10px] text-slate-500 mt-1">نسخه فایل</div></div>
                  </div>
                </div>

                <div>
                  <h4 className="text-sm font-bold mb-3">ویجت‌های استفاده‌شده</h4>
                  <div className="flex flex-wrap gap-2">
                    {selectedTemplate.widgetTypes.length ? selectedTemplate.widgetTypes.map((widget) => <span key={widget} className="text-[11px] font-mono rounded-lg px-2.5 py-1.5 bg-slate-900 border border-slate-800 text-cyan-300" dir="ltr">{widget}</span>) : <span className="text-xs text-slate-500">ویجت اختصاصی شناسایی نشد.</span>}
                  </div>
                </div>

                <div className="rounded-2xl border border-amber-500/20 bg-amber-500/5 p-4 text-xs text-amber-100/80 leading-6">
                  این پیش‌نمایش، ساختار واقعی JSON و اجزای قالب را نشان می‌دهد؛ رندر بصری کامل Elementor به اجرای وردپرس و خود ویرایشگر نیاز دارد. فایل اصلی تغییر داده نمی‌شود.
                </div>

                <div className="flex flex-col sm:flex-row gap-2">
                  <button type="button" onClick={() => downloadTemplate(selectedTemplate)} className="flex-1 inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-500 hover:bg-indigo-400 text-slate-950 font-bold text-sm py-3">
                    <Download className="w-4 h-4" /> دریافت فایل JSON واقعی
                  </button>
                  <button type="button" onClick={() => copyTemplate(selectedTemplate)} className="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-100 text-sm py-3 px-4">
                    {copied ? <CheckCircle2 className="w-4 h-4 text-emerald-400" /> : <Copy className="w-4 h-4" />}
                    {copied ? 'کپی شد' : 'کپی JSON'}
                  </button>
                </div>
                <div className="text-xs text-slate-500 flex items-start gap-2"><FileJson className="w-4 h-4 shrink-0 mt-0.5" /> برای درون‌ریزی در سایت وردپرسی، از پیشخوان افزونه Universal Elementor Suite و بخش «بانک قالب‌ها» استفاده کنید. درون‌ریزی مستقیم از این پنجره هنوز به API احراز هویت‌شده متصل نشده است.</div>
              </div>
            ) : (
              <div className="h-full flex flex-col items-center justify-center text-slate-500 gap-3"><FileJson className="w-10 h-10" /><p className="text-sm">برای مشاهده جزئیات، یک قالب را انتخاب کنید.</p></div>
            )}
          </div>
        </div>
        <footer className="border-t border-slate-800 p-4 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
          <span>منبع داده: elementor-addon-suite/templates/*.json</span>
          <span>دانلود و کپی از محتوای واقعی فایل‌ها انجام می‌شود؛ هیچ نصب ساختگی انجام نمی‌شود.</span>
        </footer>
      </section>
    </div>
  );
};
