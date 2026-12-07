import React, { useState } from 'react';
import { X, Package, Search, Sparkles, AlertTriangle, Lock } from 'lucide-react';
import { useToast } from '../../context/ToastContext';

interface SedRazaviLibraryModalProps {
  isOpen: boolean;
  onClose: () => void;
}

interface PackageItem {
  package_id: string;
  version: string;
  type: string;
  title: string;
  title_en: string;
  publisher: string;
  publisher_handle: string;
  license: string;
  trust_level: 'unverified_metadata';
  installable: false;
  artifact_status: 'metadata_only';
  description: string;
  requires: {
    wordpress: string;
    php: string;
    plugins: string[];
  };
  editor_parity: {
    gutenberg: 'native' | 'adapter' | 'fallback';
    elementor: 'native' | 'adapter' | 'fallback';
  };
  artifact: {
    url: string;
    sha256: string;
    size_kb: number;
  };
  tags: string[];
}

const PACKAGES_CATALOG: PackageItem[] = [
  {
    package_id: 'sedrazavi.legal.level-a',
    version: '25.0.0',
    type: 'vertical-pack',
    title: 'سامانه حقوقی جامع وکلا و دفاتر حقوقی (سطح A - پرچم‌دار)',
    title_en: 'Legal Firm Sovereign Suite Level-A',
    publisher: 'SedRazavi (سید امیر حسین رضوی فردویی)',
    publisher_handle: '@sedrazavi',
    license: 'GPL-3.0-or-later',
    trust_level: 'unverified_metadata',
    installable: false,
    artifact_status: 'metadata_only',
    description: 'پکیج مرجع وکالت: صفحات عمومی، فرم اینتیک با حداقل‌سازی داده، نوبت‌دهی تقویمی، اسکیما و سئوی فنی.',
    requires: { wordpress: '>=6.4', php: '>=8.1', plugins: [] },
    editor_parity: { gutenberg: 'native', elementor: 'adapter' },
    tags: ['حقوقی', 'وکالت', 'گوتنبرگ', 'اینتیک'],
  },
  {
    package_id: 'sedrazavi.snapelement.catalog',
    version: '4.2.0',
    type: 'design-archetype',
    title: 'کاتالوگ اتمیک SnapElement با متغیرهای توکن بومی',
    title_en: 'SnapElement Unstyled Atomic Kits',
    publisher: 'SnapElement & SedRazavi',
    publisher_handle: '@sedrazavi',
    license: 'MIT',
    trust_level: 'unverified_metadata',
    installable: false,
    artifact_status: 'metadata_only',
    description: 'مجموعه کامپوننت‌های بدون استایل المنتور V3/V4 کانتینری با کپی ۱-کلیک JSON و سازگاری گلوبال توکن.',
    requires: { wordpress: '>=6.2', php: '>=8.0', plugins: ['elementor'] },
    editor_parity: { gutenberg: 'adapter', elementor: 'native' },
    tags: ['المنتور', 'کانتینر', 'SnapElement', 'بدون استایل'],
  },
  {
    package_id: 'sedrazavi.girih.vector-engine',
    version: '3.1.0',
    type: 'svg-asset',
    title: 'موتور وکتور و هندسه پارامتریک گره‌چینی ایرانی-اسلامی',
    title_en: 'Persian Girih Parametric Vector Engine',
    publisher: 'SedRazavi (سید امیر حسین رضوی فردویی)',
    publisher_handle: '@sedrazavi',
    license: 'GPL-3.0-or-later',
    trust_level: 'unverified_metadata',
    installable: false,
    artifact_status: 'metadata_only',
    description: 'تولید فرمولیک شمسه ۸ و ۱۰ و ۱۲ پر، کاربندی و ستاره‌های هندسی اسلیمی به صورت SVG سبک زیر ۲ کیلوبایت.',
    requires: { wordpress: '>=6.0', php: '>=8.0', plugins: [] },
    editor_parity: { gutenberg: 'native', elementor: 'native' },
    tags: ['گره‌چینی', 'شمسه', 'SVG', 'معماری اصیل'],
  },
  {
    package_id: 'sedrazavi.agency.designer-starter',
    version: '2.6.0',
    type: 'starter-site',
    title: 'بسته استارتر طراحان وب و وردپرس‌کاران حرفه‌ای (Gutenberg-First)',
    title_en: 'Web Agency & WordPress Designer Starter',
    publisher: 'SedRazavi',
    publisher_handle: '@sedrazavi',
    license: 'GPL-3.0-or-later',
    trust_level: 'unverified_metadata',
    installable: false,
    artifact_status: 'metadata_only',
    description: 'طراحی با گوتنبرگ خالص، سرعت زیر ۱ ثانیه، حذف پلاگین‌های سنگین، درگاه ترمینال یونیکس و محاسبه‌گر هوشمند.',
    requires: { wordpress: '>=6.5', php: '>=8.1', plugins: [] },
    editor_parity: { gutenberg: 'native', elementor: 'adapter' },
    tags: ['آژانس وب', 'گوتنبرگ', 'ترمینال CLI', 'سریع'],
  },
];

export const SedRazaviLibraryModal: React.FC<SedRazaviLibraryModalProps> = ({
  isOpen,
  onClose,
}) => {
  const { showToast } = useToast();
  const [searchQuery, setSearchQuery] = useState('');
  const [selectedType, setSelectedType] = useState<string>('all');
  const [selectedEditor, setSelectedEditor] = useState<string>('all');

  if (!isOpen) return null;

  const filteredPackages = PACKAGES_CATALOG.filter((pkg) => {
    if (selectedType !== 'all' && pkg.type !== selectedType) return false;
    if (selectedEditor === 'gutenberg' && pkg.editor_parity.gutenberg !== 'native') return false;
    if (selectedEditor === 'elementor' && pkg.editor_parity.elementor !== 'native') return false;
    if (searchQuery) {
      const q = searchQuery.toLowerCase();
      const match =
        pkg.title.toLowerCase().includes(q) ||
        pkg.package_id.toLowerCase().includes(q) ||
        pkg.description.toLowerCase().includes(q) ||
        pkg.tags.some((t) => t.toLowerCase().includes(q));
      if (!match) return false;
    }
    return true;
  });


  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md overflow-y-auto">
      <div className="relative w-full max-w-5xl bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-8 text-white shadow-2xl my-8 max-h-[90vh] flex flex-col font-sans" dir="rtl">
        {/* Top Header */}
        <div className="flex items-center justify-between pb-6 border-b border-slate-800 shrink-0">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-2xl bg-gradient-to-tr from-indigo-600 to-cyan-500 flex items-center justify-center font-bold shadow-lg shadow-indigo-600/30">
              <Package className="w-5 h-5 text-white" />
            </div>
            <div>
              <div className="flex items-center gap-2">
                <h2 className="text-lg sm:text-xl font-black text-white">
                  کتابخانه مرکزی بسته‌ها — SedRazavi Library
                </h2>
                <span className="text-[10px] px-2 py-0.5 rounded-full font-mono bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 font-bold">
                  v25.0 Master Roadmap
                </span>
              </div>
              <p className="text-xs text-slate-400">
                کاتالوگ فرادادهٔ قالب‌ها و بسته‌ها؛ نصب واقعی هنوز فعال نشده است
              </p>
            </div>
          </div>

          <button
            type="button"
            onClick={onClose}
            className="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white transition-colors cursor-pointer"
            aria-label="بستن پنجره"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        <div className="mt-4 rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 text-xs text-amber-200 flex items-start gap-2" role="status">
          <AlertTriangle className="w-4 h-4 shrink-0 mt-0.5" />
          <div>
            <strong className="block mb-1">حالت پیش‌نمایش — نصب غیرفعال</strong>
            این موارد فعلاً فقط فرادادهٔ کاتالوگ هستند. فایل انتشار، هش SHA-256 و منبع امضا هنوز مستقلاً تأیید نشده‌اند؛ بنابراین نصب و Rollback در این نسخه اجرا نمی‌شوند.
          </div>
        </div>

        {/* Filter & Search Bar */}
        <div className="py-4 flex flex-col md:flex-row items-center justify-between gap-3 shrink-0">
          <div className="relative w-full md:w-80">
            <Search className="w-4 h-4 text-slate-400 absolute right-3 top-3" />
            <input
              type="text"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              placeholder="جستجو در نام، تگ یا شناسه بسته..."
              className="w-full bg-slate-950 border border-slate-800 rounded-xl pr-9 pl-4 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500"
            />
          </div>

          <div className="flex flex-wrap items-center gap-2 w-full md:w-auto">
            <select
              value={selectedType}
              onChange={(e) => setSelectedType(e.target.value)}
              className="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-300 focus:outline-none cursor-pointer"
            >
              <option value="all">همه دسته‌ها (All Types)</option>
              <option value="vertical-pack">بسته‌های عمودی تخصصی (Vertical)</option>
              <option value="design-archetype">آرک‌تایپ‌های طراحی (Design)</option>
              <option value="starter-site">سایت‌های استارتر (Starter)</option>
              <option value="svg-asset">موتورهای وکتور و هندسه (SVG)</option>
            </select>

            <select
              value={selectedEditor}
              onChange={(e) => setSelectedEditor(e.target.value)}
              className="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-300 focus:outline-none cursor-pointer"
            >
              <option value="all">همه ادیتورها</option>
              <option value="gutenberg">گوتنبرگ بومی (Gutenberg Native)</option>
              <option value="elementor">المنتور بومی (Elementor Native)</option>
            </select>
          </div>
        </div>

        {/* Package Grid List */}
        <div className="flex-1 overflow-y-auto space-y-4 pr-1">
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {filteredPackages.map((pkg) => (
              <div
                key={pkg.package_id}
                className="bg-slate-950/80 border border-slate-800 rounded-2xl p-5 flex flex-col justify-between"
              >
                <div>
                  <div className="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <span className="text-[10px] font-mono font-bold bg-slate-900 text-indigo-400 px-2 py-0.5 rounded border border-slate-800">
                      {pkg.package_id}
                    </span>
                    <div className="flex items-center gap-1.5">
                      <span className="text-[10px] bg-amber-500/10 text-amber-300 border border-amber-500/20 px-2 py-0.5 rounded-full font-bold">
                        فرادادهٔ تأییدنشده
                      </span>
                      <span className="text-[10px] bg-slate-800 text-slate-400 border border-slate-700 px-2 py-0.5 rounded-full font-bold">
                        غیرقابل نصب
                      </span>
                    </div>
                  </div>

                  <h3 className="font-bold text-sm text-white mb-1.5">{pkg.title}</h3>
                  <p className="text-xs text-slate-400 leading-relaxed mb-3">{pkg.description}</p>

                  <div className="bg-slate-900/90 rounded-xl p-2.5 border border-slate-800/80 text-[11px] font-mono space-y-1 mb-3">
                    <div className="flex justify-between">
                      <span className="text-slate-400">Gutenberg Core:</span>
                      <span className={pkg.editor_parity.gutenberg === 'native' ? 'text-cyan-400 font-bold' : 'text-slate-400'}>
                        {pkg.editor_parity.gutenberg}
                      </span>
                    </div>
                    <div className="flex justify-between">
                      <span className="text-slate-400">Elementor V3/V4:</span>
                      <span className={pkg.editor_parity.elementor === 'native' ? 'text-indigo-400 font-bold' : 'text-slate-400'}>
                        {pkg.editor_parity.elementor}
                      </span>
                    </div>
                  </div>

                  <div className="flex items-center gap-2 text-[11px] text-slate-400 bg-slate-900/50 p-2 rounded-lg border border-slate-800/50">
                    <Lock className="w-3.5 h-3.5 text-amber-300" />
                    <span>فایل و checksum انتشار هنوز تأیید نشده‌اند</span>
                  </div>
                </div>

                <div className="flex items-center justify-between pt-3 mt-4 border-t border-slate-800/80 text-xs">
                  <span className="text-slate-400 font-mono">v{pkg.version}</span>
                  <button
                    type="button"
                    disabled
                    aria-disabled="true"
                    title="نصب تا زمان انتشار و تأیید فایل واقعی غیرفعال است"
                    className="px-4 py-1.5 rounded-xl bg-slate-800 text-slate-500 text-xs font-bold cursor-not-allowed flex items-center gap-1"
                  >
                    <Lock className="w-3.5 h-3.5" />
                    <span>نصب فعلاً غیرفعال</span>
                  </button>
                </div>
              </div>
            ))}
          </div>
        </div>

        {/* Footer Info Strip */}
        <div className="pt-4 border-t border-slate-800 shrink-0 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-400 gap-2">
          <div className="flex items-center gap-2">
            <Sparkles className="w-3.5 h-3.5 text-cyan-400" />
            <span>ناشر رسمی: سید امیر حسین رضوی فردویی</span>
            <span className="text-slate-600">•</span>
            <span className="font-mono text-cyan-400">@sedrazavi</span>
          </div>
          <div className="flex items-center gap-3 text-[11px]">
            <span>سازگار با PHP 8.x و WP 6.x</span>
            <span className="text-emerald-400 font-bold">بدون وابستگی خارجی CDN</span>
          </div>
        </div>
      </div>
    </div>
  );
};
