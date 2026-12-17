import { useEffect, useMemo, useState } from "react";
import {
  ArrowDown,
  ArrowRight,
  ArrowUpRight,
  BookOpen,
  Check,
  Clock3,
  Facebook,
  FileCheck2,
  FileText,
  Instagram,
  Menu,
  MessageCircle,
  Music2,
  Presentation,
  Quote,
  Send,
  ShieldCheck,
  Sparkles,
  Youtube,
  X,
} from "lucide-react";

const categories = [
  { id: 1, title: "Skripsi & Tugas Akhir", short: "Skripsi", icon: BookOpen },
  { id: 2, title: "Olah Data Statistik (SPSS)", short: "Olah data", icon: FileCheck2 },
  { id: 3, title: "Pembuatan Slide PPT Presentasi", short: "Presentasi", icon: Presentation },
  { id: 4, title: "Rapikan Bahan & Formatting Dokumen", short: "Formatting", icon: FileText },
  { id: 5, title: "Pengerjaan Tugas Kuliah Harian", short: "Tugas kuliah", icon: Sparkles },
];

const packages = [
  { id: 1, category: 1, name: "Paket Sempro (Bab 1–3)", detail: "Paket · 3x revisi", price: 350000, maxPrice: null, priceType: "starting_from", tag: "Paling dicari", revisions: 3 },
  { id: 2, category: 1, name: "Paket Semhas / Sidang (Bab 4–6)", detail: "Paket · 3x revisi", price: 450000, maxPrice: null, priceType: "starting_from", tag: "", revisions: 3 },
  { id: 3, category: 1, name: "Paket Full All-In (Bab 1–6)", detail: "Paket · 5x revisi", price: 750000, maxPrice: null, priceType: "starting_from", tag: "Paket lengkap", revisions: 5 },
  { id: 4, category: 2, name: "Olah Data SPSS — Paket Basic", detail: "Paket · 2x revisi", price: 120000, maxPrice: 150000, priceType: "range", tag: "", revisions: 2 },
  { id: 5, category: 2, name: "Olah Data SPSS — Paket Lengkap", detail: "Paket · 2x revisi", price: 180000, maxPrice: 250000, priceType: "range", tag: "Favorit", revisions: 2 },
  { id: 6, category: 3, name: "PPT Tugas Kuliah Biasa (5–10 Slide)", detail: "File · 2x revisi", price: 50000, maxPrice: null, priceType: "fixed", tag: "", revisions: 2 },
  { id: 7, category: 3, name: "PPT Sempro / Semhas / Sidang Premium (10–20 Slide)", detail: "File · 2x revisi", price: 65000, maxPrice: 90000, priceType: "range", tag: "Premium", revisions: 2 },
  { id: 8, category: 4, name: "Rapikan Format Skripsi / Makalah (Layouting)", detail: "File · 2x revisi", price: 35000, maxPrice: 60000, priceType: "range", tag: "", revisions: 2 },
  { id: 9, category: 4, name: "Rapikan Sitasi & Daftar Pustaka (Mendeley / Zotero)", detail: "File · 2x revisi", price: 25000, maxPrice: 40000, priceType: "range", tag: "", revisions: 2 },
  { id: 10, category: 5, name: "Tugas Ringkas / Resume / Esai / Soal Jawab", detail: "Tugas · 1x revisi", price: 20000, maxPrice: 40000, priceType: "range", tag: "", revisions: 1 },
  { id: 11, category: 5, name: "Makalah Lengkap + Cover & Daftar Pustaka", detail: "Makalah · 2x revisi", price: 45000, maxPrice: 75000, priceType: "range", tag: "", revisions: 2 },
  { id: 12, category: 5, name: "Laporan Praktikum / Analisis Kasus", detail: "Laporan · 2x revisi", price: 50000, maxPrice: 85000, priceType: "range", tag: "", revisions: 2 },
];

const formatCurrency = (price: number) =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(price);

type CategoryItem = { id: number; title: string; short: string; icon: typeof Sparkles };
type PackageItem = {
  id: number;
  category: number;
  name: string;
  detail: string;
  price: number;
  maxPrice: number | null;
  priceType: "fixed" | "starting_from" | "range";
  tag: string;
  revisions: number;
};
type SocialLinks = {
  tiktok_url: string;
  instagram_url: string;
  telegram_url: string;
  facebook_url: string;
  youtube_url: string;
};
type SiteContent = Record<string, string>;
type SiteSettings = {
  brand_name: string;
  official_whatsapp: string;
  instagram_handle: string;
  tiktok_handle: string;
  bank_info: string;
  livechat_greeting: string;
  logo_url: string;
  poster_url: string;
  primary_color: string;
  secondary_color: string;
  content: SiteContent;
  social_links: SocialLinks;
};
type PublicTestimonial = {
  rating: number;
  comment: string;
  package_title: string;
  display_name: string;
};
type PublicCatalogResponse = {
  categories: Array<{ id: number; name: string; slug: string }>;
  packages: Array<{
    id: number;
    category_id: number;
    title: string;
    price_type: "fixed" | "starting_from" | "range";
    base_price: number;
    max_price: number | null;
    max_revisions: number;
    unit_label: string | null;
    description: string | null;
  }>;
  settings: SiteSettings;
  testimonials: PublicTestimonial[];
};

function isPublicCatalog(value: unknown): value is PublicCatalogResponse {
  if (typeof value !== "object" || value === null) return false;
  const data = value as Record<string, unknown>;
  const isRecord = (item: unknown): item is Record<string, unknown> =>
    typeof item === "object" && item !== null;
  const validCategories = Array.isArray(data.categories) && data.categories.every((item) =>
    isRecord(item) && typeof item.id === "number" && typeof item.name === "string"
      && typeof item.slug === "string");
  const validPackages = Array.isArray(data.packages) && data.packages.every((item) =>
    isRecord(item) && typeof item.id === "number" && typeof item.category_id === "number"
      && typeof item.title === "string"
      && ["fixed", "starting_from", "range"].includes(String(item.price_type))
      && typeof item.base_price === "number"
      && (item.max_price === null || typeof item.max_price === "number")
      && typeof item.max_revisions === "number"
      && (item.unit_label === null || typeof item.unit_label === "string")
      && (item.description === null || typeof item.description === "string"));
  const validSettings = isRecord(data.settings)
    && ["brand_name", "official_whatsapp", "instagram_handle", "tiktok_handle", "bank_info", "livechat_greeting"]
      .every((key) => typeof data.settings[key] === "string")
    && typeof data.settings.logo_url === "string"
    && typeof data.settings.poster_url === "string"
    && typeof data.settings.primary_color === "string" && /^#[\da-f]{6}$/i.test(data.settings.primary_color)
    && typeof data.settings.secondary_color === "string" && /^#[\da-f]{6}$/i.test(data.settings.secondary_color)
    && isRecord(data.settings.content)
    && Object.keys(defaultSiteContent).every((key) => typeof data.settings.content[key] === "string")
    && isRecord(data.settings.social_links)
    && ["tiktok_url", "instagram_url", "telegram_url", "facebook_url", "youtube_url"]
      .every((key) => typeof data.settings.social_links[key] === "string");
  const validTestimonials = Array.isArray(data.testimonials) && data.testimonials.every((item) =>
    isRecord(item) && typeof item.rating === "number" && item.rating >= 1 && item.rating <= 5
      && typeof item.comment === "string" && typeof item.package_title === "string"
      && typeof item.display_name === "string");
  return validCategories && validPackages && validSettings && validTestimonials;
}

const appBasePath = (() => {
  if (typeof document === "undefined") return "";
  const base = document.querySelector<HTMLMetaElement>('meta[name="mimi-base-path"]')?.content ?? "";
  return base.replace(/\/+$/, "");
})();

function displayPrice(item: PackageItem) {
  if (item.priceType === "range" && item.maxPrice !== null) {
    return `${formatCurrency(item.price)}–${formatCurrency(item.maxPrice)}`;
  }
  if (item.priceType === "fixed") return formatCurrency(item.price);
  return `Mulai ${formatCurrency(item.price)}`;
}

const socialPlatforms = [
  { key: "tiktok_url", label: "TikTok", icon: Music2 },
  { key: "instagram_url", label: "Instagram", icon: Instagram },
  { key: "telegram_url", label: "Telegram", icon: Send },
  { key: "facebook_url", label: "Facebook", icon: Facebook },
  { key: "youtube_url", label: "YouTube", icon: Youtube },
] as const;

const defaultSiteContent: SiteContent = {
  seo_title: "MIMI JOKI — Teman Perjalanan Akademikmu",
  seo_description: "Konsultasikan layanan olah data, presentasi, formatting dokumen, dan pendampingan tugas akademik bersama MIMI JOKI.",
  nav_services: "Layanan",
  nav_process: "Cara kerja",
  nav_about: "Tentang kami",
  nav_faq: "FAQ",
  nav_login: "Masuk",
  nav_register: "Daftar",
  announcement_cta: "Konsultasi WhatsApp",
  announcement_text: "Teman terbaik untuk perjalanan akademikmu",
  hero_eyebrow: "PARTNER AKADEMIK ANDALANMU",
  hero_title: "Ide hebatmu,",
  hero_highlight: "jadi karya",
  hero_title_suffix: "yang nyata.",
  hero_description: "Dari olah data sampai persiapan sidang, Mimi siap menemani proses akademikmu dengan layanan yang teliti, personal, dan tepat waktu.",
  hero_primary_label: "Jelajahi layanan",
  hero_secondary_label: "Kenali cara kerja",
  hero_proof_title: "Teman belajar yang bisa diandalkan",
  hero_proof_subtitle: "Proses transparan, hasil berkualitas",
  hero_scroll_label: "SCROLL UNTUK JELAJAHI",
  trust1_title: "Privasi terjaga",
  trust1_body: "Data dan diskusimu aman",
  trust2_title: "Tepat waktu",
  trust2_body: "Timeline jelas sejak awal",
  trust3_title: "Komunikasi mudah",
  trust3_body: "Update progres berkala",
  trust4_title: "Revisi tersedia",
  trust4_body: "Sesuai kuota tiap paket",
  services_eyebrow: "PILIH YANG KAMU BUTUHKAN",
  services_all_label: "Semua layanan",
  services_title: "Bantuan yang pas,",
  services_highlight: "di setiap langkah.",
  services_description: "Setiap perjalanan punya tantangan berbeda. Pilih layanan yang paling sesuai, lalu ceritakan kebutuhanmu ke Mimi.",
  pricing_note: "Harga dapat menyesuaikan tingkat kesulitan dan kebutuhan. Konsultasi dulu, gratis kok.",
  process_eyebrow: "GAMPANG, KAN?",
  process_title: "Mulai dari cerita,",
  process_highlight: "selesai dengan lega.",
  process_description: "Nggak perlu bingung harus mulai dari mana. Kami temani langkah demi langkah.",
  step1_title: "Ceritakan kebutuhanmu",
  step1_body: "Pilih layanan, sampaikan detail tugas, deadline, dan ekspektasimu.",
  step2_title: "Sepakati detail & harga",
  step2_body: "Kami bantu tentukan paket, estimasi pengerjaan, dan biaya yang transparan.",
  step3_title: "Terima hasil terbaik",
  step3_body: "Pantau progres, berikan masukan, dan terima hasil sesuai kesepakatan.",
  about_eyebrow: "KENALAN DENGAN MIMI",
  about_title_prefix: "Kamu tetap",
  about_title_middle: "jadi",
  about_highlight: "tokoh utama.",
  about_description: "Mimi Joki hadir sebagai teman diskusi dan pendamping akademik—membantu merapikan ide, mengolah data, dan menyiapkan presentasi agar kamu bisa melangkah lebih percaya diri.",
  about_link_label: "Kenali proses kami",
  about_value1_title: "Personal",
  about_value1_body: "Setiap kebutuhan didengar dan dibahas satu per satu.",
  about_value2_title: "Transparan",
  about_value2_body: "Detail biaya, waktu, dan revisi disepakati di awal.",
  about_value3_title: "Bertanggung jawab",
  about_value3_body: "Privasi dan komunikasi jadi bagian dari layanan.",
  testimonial_eyebrow: "CERITA DARI PELANGGAN",
  testimonial_title: "Pengalaman yang",
  testimonial_highlight: "dibagikan bersama.",
  testimonial_description: "Ulasan pelanggan yang telah menyelesaikan pesanan dan disetujui untuk ditampilkan.",
  cta_eyebrow: "SIAP MULAI?",
  cta_title: "Deadline makin dekat?",
  cta_highlight: "Jangan hadapi sendiri.",
  cta_description: "Ceritakan kebutuhanmu. Kita cari solusi yang paling pas, bareng-bareng.",
  cta_button_label: "Konsultasi WhatsApp",
  modal_eyebrow: "MULAI KONSULTASI",
  modal_title: "Yuk, mulai pesan.",
  modal_selected_label: "Pilihanmu:",
  modal_description: "Masuk atau buat akun pelanggan untuk mengisi brief, deadline, skema pembayaran, dan memantau progres pesananmu.",
  modal_button_label: "Lanjutkan pesanan",
  modal_close_label: "Tutup",
  chat_title: "Konsultasi dengan Mimi",
  chat_availability: "WhatsApp · balas sesuai jam operasional",
  chat_close_label: "Tutup panel chat",
  chat_message_label: "Pesanmu",
  chat_message_placeholder: "Ceritakan kebutuhanmu...",
  chat_send_label: "Kirim melalui WhatsApp",
  chat_unavailable: "Nomor WhatsApp belum tersedia. Silakan coba lagi nanti.",
  chat_follow_label: "Ikuti kami",
  chat_toggle_label: "Konsultasi",
  faq_eyebrow: "MASIH ADA PERTANYAAN?",
  faq_title: "Yang sering",
  faq_highlight: "ditanyain.",
  faq_description: "Belum menemukan jawabannya? Mulai konsultasi dan ceritakan kebutuhanmu.",
  faq_contact_label: "Hubungi Mimi",
  faq1_question: "Layanan apa saja yang tersedia?",
  faq1_answer: "Mimi menyediakan bantuan skripsi dan tugas akhir, olah data statistik SPSS, pembuatan slide presentasi, formatting dokumen, serta tugas kuliah harian.",
  faq2_question: "Bagaimana cara menentukan harga?",
  faq2_answer: "Harga awal tercantum di katalog. Biaya final dikonfirmasi setelah kebutuhan, tingkat kesulitan, dan deadline dibahas bersama.",
  faq3_question: "Apakah saya bisa meminta revisi?",
  faq3_answer: "Setiap paket memiliki kuota revisi yang tercantum di detail layanan. Sampaikan catatanmu dalam periode pengerjaan yang disepakati.",
  faq4_question: "Bagaimana dengan pembayaran?",
  faq4_answer: "Skema pembayaran—termasuk opsi DP 50% atau pembayaran penuh—dibahas saat konfirmasi pesanan. Bukti pembayaran akan diverifikasi oleh admin.",
  faq5_question: "Apakah data dan identitas saya aman?",
  faq5_answer: "Privasi pelanggan kami jaga. Informasi tugas hanya digunakan untuk keperluan konsultasi dan pengerjaan pesanan.",
  footer_description: "Menemani proses akademikmu,\nsatu langkah demi satu langkah.",
  footer_explore_label: "Jelajahi",
  footer_help_label: "Bantuan",
  footer_payment_label: "Pembayaran",
  footer_copyright: "Dibuat dengan sepenuh hati.",
  footer_closing: "Belajar bareng, bertumbuh bareng",
};

function SocialChatWidget({ settings, content }: { settings: SiteSettings; content: SiteContent }) {
  const [isOpen, setIsOpen] = useState(false);
  const [message, setMessage] = useState("");
  const phone = settings.official_whatsapp.replace(/\D/g, "");
  const waUrl = phone
    ? `https://wa.me/${phone}?text=${encodeURIComponent(message.trim() || settings.livechat_greeting)}`
    : "";

  return (
    <aside className="social-chat-widget" aria-label={`${content.chat_title} dan sosial media ${settings.brand_name}`}>
      {isOpen && <section className="social-chat-panel" aria-label="Panel konsultasi WhatsApp">
        <div className="social-chat-heading">
          <span className="chat-online-dot" />
          <div><strong>{content.chat_title}</strong><small>{content.chat_availability}</small></div>
          <button type="button" onClick={() => setIsOpen(false)} aria-label={content.chat_close_label}><X size={17} /></button>
        </div>
        <p className="social-chat-greeting">{settings.livechat_greeting}</p>
        <label className="social-chat-label" htmlFor="quick-chat-message">{content.chat_message_label}</label>
        <textarea id="quick-chat-message" rows={3} maxLength={1000} value={message} onChange={(event) => setMessage(event.target.value)} placeholder={content.chat_message_placeholder} />
        {waUrl
          ? <a className="social-chat-send" href={waUrl} target="_blank" rel="noreferrer"><MessageCircle size={16} /> {content.chat_send_label}</a>
          : <p className="social-chat-unavailable">{content.chat_unavailable}</p>}
        <div className="social-chat-divider"><span>{content.chat_follow_label}</span></div>
        <div className="social-chat-links">
          {phone && <a href={`https://wa.me/${phone}`} target="_blank" rel="noreferrer" aria-label="WhatsApp"><MessageCircle /></a>}
          {socialPlatforms.map(({ key, label, icon: Icon }) => settings.social_links[key]
            ? <a key={key} href={settings.social_links[key]} target="_blank" rel="noreferrer" aria-label={label}><Icon /></a>
            : null)}
        </div>
      </section>}
      <button className="social-chat-toggle" type="button" onClick={() => setIsOpen(!isOpen)} aria-expanded={isOpen} aria-label={isOpen ? content.chat_close_label : content.chat_title}>
        {isOpen ? <X size={23} /> : <MessageCircle size={23} />}
        {!isOpen && <span>{content.chat_toggle_label}</span>}
      </button>
    </aside>
  );
}

function App() {
  const [activeCategory, setActiveCategory] = useState<number | "all">("all");
  const [menuOpen, setMenuOpen] = useState(false);
  const [selectedPackage, setSelectedPackage] = useState<PackageItem | null>(null);
  const [catalogCategories, setCatalogCategories] = useState<CategoryItem[]>(categories);
  const [catalogPackages, setCatalogPackages] = useState<PackageItem[]>(packages);
  const [catalogWarning, setCatalogWarning] = useState("");
  const [siteSettings, setSiteSettings] = useState<SiteSettings>({
    brand_name: "MIMI JOKI",
    official_whatsapp: "6282211697190",
    instagram_handle: "@jasajokimu2026",
    tiktok_handle: "@jasajokimu2026",
    bank_info: "",
    livechat_greeting: "Halo! Ada yang bisa kami bantu terkait tugas atau skripsi Anda?",
    logo_url: "/logo-mimi-joki.svg",
    poster_url: "/poster-mimi-joki.png",
    primary_color: "#376d57",
    secondary_color: "#285543",
    content: defaultSiteContent,
    social_links: { tiktok_url: "", instagram_url: "", telegram_url: "", facebook_url: "", youtube_url: "" },
  });
  const [testimonials, setTestimonials] = useState<PublicTestimonial[]>([]);
  useEffect(() => {
    let active = true;
    fetch(`${appBasePath}/public-config.php`, { headers: { Accept: "application/json" } })
      .then(async (response) => {
        if (!response.ok) throw new Error(`Catalog request failed with status ${response.status}`);
        const payload: unknown = await response.json();
        if (!isPublicCatalog(payload)) throw new Error("Catalog response has an invalid shape");
        if (!active) return;
        const nextCategories: CategoryItem[] = payload.categories.map((entry) => {
          const fallback = categories.find((item) => item.id === entry.id);
          return {
            id: entry.id,
            title: entry.name,
            short: fallback && fallback.title === entry.name
              ? fallback.short
              : entry.name.length > 20 ? `${entry.name.slice(0, 19)}…` : entry.name,
            icon: fallback?.icon ?? Sparkles,
          };
        });
        const nextPackages: PackageItem[] = payload.packages.map((entry) => {
          const fallback = packages.find((item) => item.id === entry.id);
          return {
            id: entry.id,
            category: entry.category_id,
            name: entry.title,
            detail: entry.description ?? fallback?.detail ?? "",
            price: entry.base_price,
            maxPrice: entry.max_price,
            priceType: entry.price_type,
            tag: fallback?.tag ?? "",
            revisions: entry.max_revisions,
          };
        });
        setCatalogCategories(nextCategories);
        setCatalogPackages(nextPackages);
        setSiteSettings(payload.settings);
        setTestimonials(payload.testimonials);
        setCatalogWarning("");
      })
      .catch((error: unknown) => {
        if (!active) return;
        console.error("Could not load the live MIMI JOKI catalog.", error);
        setCatalogWarning("Katalog pratinjau ditampilkan; informasi terbaru belum dapat dimuat.");
      });
    return () => { active = false; };
  }, []);
  useEffect(() => {
    document.documentElement.style.setProperty("--green", siteSettings.primary_color);
    document.documentElement.style.setProperty("--green-dark", siteSettings.secondary_color);
    document.title = siteSettings.content.seo_title;
    document.querySelector<HTMLMetaElement>('meta[name="description"]')
      ?.setAttribute("content", siteSettings.content.seo_description);
    document.querySelector<HTMLMetaElement>('meta[property="og:title"]')
      ?.setAttribute("content", siteSettings.content.seo_title);
    document.querySelector<HTMLMetaElement>('meta[property="og:description"]')
      ?.setAttribute("content", siteSettings.content.seo_description);
    document.querySelector<HTMLMetaElement>('meta[property="og:site_name"]')
      ?.setAttribute("content", siteSettings.brand_name);
  }, [
    siteSettings.primary_color,
    siteSettings.secondary_color,
    siteSettings.content.seo_title,
    siteSettings.content.seo_description,
    siteSettings.brand_name,
  ]);
  const content = siteSettings.content;
  const visiblePackages = useMemo(
    () => catalogPackages.filter((item) => activeCategory === "all" || item.category === activeCategory),
    [activeCategory, catalogPackages],
  );
  const waDigits = siteSettings.official_whatsapp.replace(/\D/g, "");
  const whatsappUrl = waDigits ? `https://wa.me/${waDigits}` : "#layanan";

  function closeOrder() {
    setSelectedPackage(null);
  }

  return (
    <div className="site-shell">
      <div className="announcement">
        <Sparkles size={14} />
        <span>{content.announcement_text}</span>
        <a href={whatsappUrl} target="_blank" rel="noreferrer">{content.announcement_cta} <ArrowRight size={13} /></a>
      </div>

      <header className="site-header">
        <a href="#beranda" className="brand" aria-label="MIMI JOKI, beranda">
          <img className="brand-logo" src={`${appBasePath}${siteSettings.logo_url}`} alt="" />
          <span className="brand-name">{siteSettings.brand_name.replace(/\s+/g, "").toLowerCase().startsWith("mimijoki") ? <>mimi<span>joki</span></> : siteSettings.brand_name}</span>
        </a>
        <button className="mobile-menu-button" onClick={() => setMenuOpen(!menuOpen)} aria-label={menuOpen ? "Tutup menu" : "Buka menu"}>
          {menuOpen ? <X size={21} /> : <Menu size={21} />}
        </button>
        <nav className={menuOpen ? "main-nav is-open" : "main-nav"}>
          <a onClick={() => setMenuOpen(false)} href="#layanan">{content.nav_services}</a>
          <a onClick={() => setMenuOpen(false)} href="#cara-kerja">{content.nav_process}</a>
          <a onClick={() => setMenuOpen(false)} href="#tentang">{content.nav_about}</a>
          <a onClick={() => setMenuOpen(false)} href="#faq">{content.nav_faq}</a>
          <a onClick={() => setMenuOpen(false)} href={`${appBasePath}/login.php`}>{content.nav_login}</a>
          <a className="nav-cta" onClick={() => setMenuOpen(false)} href={`${appBasePath}/register.php`}>{content.nav_register} <ArrowUpRight size={15} /></a>
        </nav>
      </header>

      <main>
        <section className="hero-section" id="beranda">
          <div className="hero-copy">
            <div className="eyebrow"><span className="eyebrow-dot" /> {content.hero_eyebrow}</div>
            <h1>{content.hero_title}<br /><span>{content.hero_highlight}</span> {content.hero_title_suffix}</h1>
            <p className="hero-description">{content.hero_description}</p>
            <div className="hero-actions">
              <a className="button button-primary" href="#layanan">{content.hero_primary_label} <ArrowRight size={17} /></a>
              <a className="button button-quiet" href="#cara-kerja"><span className="play-icon"><ArrowDown size={14} /></span> {content.hero_secondary_label}</a>
            </div>
            <div className="hero-proof">
              <div className="avatar-stack" aria-hidden="true"><span>R</span><span>A</span><span>N</span><span>+</span></div>
              <div><strong>{content.hero_proof_title}</strong><small>{content.hero_proof_subtitle}</small></div>
            </div>
          </div>

          <div className="hero-art poster-art">
            <a href={`${appBasePath}${siteSettings.poster_url}`} target="_blank" rel="noreferrer" aria-label={`Buka poster layanan ${siteSettings.brand_name} ukuran penuh`}>
              <img src={`${appBasePath}${siteSettings.poster_url}`} alt={`Poster layanan ${siteSettings.brand_name}`} />
            </a>
          </div>
          <a className="scroll-cue" href="#layanan"><span /> {content.hero_scroll_label}</a>
        </section>

        <section className="trust-strip" aria-label="Keunggulan layanan">
          <div><ShieldCheck /><span><b>{content.trust1_title}</b><small>{content.trust1_body}</small></span></div>
          <div><Clock3 /><span><b>{content.trust2_title}</b><small>{content.trust2_body}</small></span></div>
          <div><MessageCircle /><span><b>{content.trust3_title}</b><small>{content.trust3_body}</small></span></div>
          <div><Check /><span><b>{content.trust4_title}</b><small>{content.trust4_body}</small></span></div>
        </section>

        <section className="services-section section-wrap" id="layanan">
          <div className="section-heading">
            <div><div className="eyebrow"><span className="eyebrow-dot" /> {content.services_eyebrow}</div><h2>{content.services_title}<br /><span>{content.services_highlight}</span></h2></div>
            <p>{content.services_description}</p>
          </div>
          <div className="category-list" role="tablist" aria-label="Filter kategori layanan">
            <button className={activeCategory === "all" ? "category-chip active" : "category-chip"} onClick={() => setActiveCategory("all")} role="tab" aria-selected={activeCategory === "all"}>{content.services_all_label} <span>{catalogPackages.length}</span></button>
            {catalogCategories.map((category) => <button key={category.id} className={activeCategory === category.id ? "category-chip active" : "category-chip"} onClick={() => setActiveCategory(category.id)} role="tab" aria-selected={activeCategory === category.id}><category.icon size={15} />{category.short}</button>)}
          </div>
          <div className="package-grid">
            {visiblePackages.map((item) => {
              const category = catalogCategories.find((entry) => entry.id === item.category) ?? categories[0];
              return <article className="package-card" key={item.name}>
                <div className="package-topline"><span className="package-icon"><category.icon size={19} /></span>{item.tag && <span className="package-tag">{item.tag}</span>}</div>
                <div className="package-category">{category.title}</div>
                <h3>{item.name}</h3>
                <p className="package-detail">{item.detail}</p>
                <div className="package-price"><strong>{displayPrice(item)}</strong><span>{item.priceType === "fixed" ? "harga tetap" : ""}</span></div>
                <div className="package-bottom"><span><Check size={14} /> {item.revisions}x revisi</span><button aria-label={`Pilih ${item.name}`} onClick={() => setSelectedPackage(item)}><ArrowUpRight size={18} /></button></div>
              </article>;
            })}
          </div>
          <p className="pricing-note">{catalogWarning || content.pricing_note}</p>
        </section>

        <section className="process-section" id="cara-kerja">
          <div className="section-wrap">
            <div className="process-intro"><div className="eyebrow"><span className="eyebrow-dot" /> {content.process_eyebrow}</div><h2>{content.process_title}<br /><span>{content.process_highlight}</span></h2><p>{content.process_description}</p></div>
            <div className="steps-grid">
              <article className="step-card"><div className="step-number">01<span>.</span></div><div className="step-illustration step-chat"><MessageCircle size={25} /><i /><i /><i /></div><h3>{content.step1_title}</h3><p>{content.step1_body}</p></article>
              <article className="step-card"><div className="step-number">02<span>.</span></div><div className="step-illustration step-check"><FileCheck2 size={26} /><span><Check size={13} /></span></div><h3>{content.step2_title}</h3><p>{content.step2_body}</p></article>
              <article className="step-card"><div className="step-number">03<span>.</span></div><div className="step-illustration step-finish"><Sparkles size={26} /><span>✓</span></div><h3>{content.step3_title}</h3><p>{content.step3_body}</p></article>
            </div>
          </div>
        </section>

        <section className="about-section section-wrap" id="tentang">
          <div className="about-stamp">
            <svg className="about-illustration" viewBox="0 0 220 220" role="img" aria-labelledby="about-illustration-title">
              <title id="about-illustration-title">Ilustrasi perjalanan akademik bersama MIMI JOKI</title>
              <circle cx="110" cy="110" r="103" fill="#f1f5ee" stroke="#dce5d8" />
              <circle cx="110" cy="110" r="91" fill="none" stroke="#e5ebe1" strokeDasharray="2 6" />
              <path d="M37 78c10-8 19-9 27-4-7 8-16 10-27 4Zm6-14c10 2 15 7 16 15-9-1-15-6-16-15Z" fill="#91ab8c" />
              <path d="m177 49 3 7 7 3-7 3-3 7-3-7-7-3 7-3 3-7Z" fill="#d89a6b" />
              <path d="m47 111 2.5 5.5L55 119l-5.5 2.5L47 127l-2.5-5.5L39 119l5.5-2.5L47 111Z" fill="#d89a6b" />
              <rect x="48" y="146" width="124" height="19" rx="5" fill="#e9b88f" />
              <path d="M58 146h104v5H58z" fill="#f4d0ad" />
              <rect x="56" y="128" width="111" height="20" rx="5" fill="#719278" />
              <path d="M66 128h91v5H66z" fill="#9db49a" />
              <path d="M52 91c22-8 43-5 58 8 15-13 36-16 58-8v44c-22-8-43-5-58 8-15-13-36-16-58-8V91Z" fill="#fffdf7" stroke="#6b8c70" strokeWidth="2" strokeLinejoin="round" />
              <path d="M110 99v44M64 101c13-4 26-3 37 2m-37 7c12-3 23-2 34 2m-34 7c10-2 20-1 29 2m57-18c-13-4-26-3-37 2m37 7c-12-3-23-2-34 2m34 7c-10-2-20-1-29 2" fill="none" stroke="#c9d6c5" strokeWidth="2" strokeLinecap="round" />
              <path d="m153 86 8-12 8 5-8 12-10 5 2-10Z" fill="#d89a6b" stroke="#fffdf7" strokeWidth="2" strokeLinejoin="round" />
              <text x="110" y="181" textAnchor="middle" fill="#55775c" fontFamily="Manrope, sans-serif" fontSize="9" fontWeight="800" letterSpacing="2">MIMI JOKI</text>
              <text x="110" y="192" textAnchor="middle" fill="#8a9b88" fontFamily="Manrope, sans-serif" fontSize="6" fontWeight="700" letterSpacing="1.5">YOUR ACADEMIC BUDDY</text>
            </svg>
          </div>
          <div className="about-copy"><div className="eyebrow"><span className="eyebrow-dot" /> {content.about_eyebrow}</div><h2>{content.about_title_prefix}<br />{content.about_title_middle} <span>{content.about_highlight}</span></h2><p>{content.about_description}</p><a href="#cara-kerja" className="text-link">{content.about_link_label} <ArrowRight size={16} /></a></div>
          <div className="about-values"><div><span>01</span><b>{content.about_value1_title}</b><p>{content.about_value1_body}</p></div><div><span>02</span><b>{content.about_value2_title}</b><p>{content.about_value2_body}</p></div><div><span>03</span><b>{content.about_value3_title}</b><p>{content.about_value3_body}</p></div></div>
        </section>

        {testimonials.length > 0 && <section className="testimonials-section section-wrap" id="testimoni">
          <div className="section-heading">
            <div><div className="eyebrow"><span className="eyebrow-dot" /> {content.testimonial_eyebrow}</div><h2>{content.testimonial_title}<br /><span>{content.testimonial_highlight}</span></h2></div>
            <p>{content.testimonial_description}</p>
          </div>
          <div className="testimonials-grid">
            {testimonials.map((testimonial, index) => <article className="testimonial-card" key={`${testimonial.package_title}-${index}`}>
              <div className="testimonial-card-top"><span className="testimonial-stars" aria-label={`Rating ${testimonial.rating} dari 5`}>{`${"★".repeat(testimonial.rating)}${"☆".repeat(5 - testimonial.rating)}`}</span><Quote size={17} /></div>
              <p>{testimonial.comment}</p>
              <div className="testimonial-card-footer"><strong>{testimonial.display_name}</strong><span>{testimonial.package_title}</span></div>
            </article>)}
          </div>
        </section>}

        <section className="cta-section">
          <div className="cta-pattern" />
          <div className="cta-content"><div className="eyebrow"><span className="eyebrow-dot" /> {content.cta_eyebrow}</div><h2>{content.cta_title}<br /><span>{content.cta_highlight}</span></h2><p>{content.cta_description}</p><a className="button button-light" href={whatsappUrl} target="_blank" rel="noreferrer">{content.cta_button_label} <ArrowRight size={17} /></a></div>
          <div className="cta-progress-card" role="img" aria-label="Ilustrasi progres pesanan: konsultasi selesai, pengerjaan berlangsung, lalu hasil siap ditinjau">
            <div className="progress-card-heading"><div><span>PERJALANAN PESANAN</span><strong>Progres bertahap</strong></div><i><Check size={17} /></i></div>
            <div className="progress-card-status"><span>Dalam pengerjaan</span><b>70%</b></div>
            <div className="progress-card-track"><span /></div>
            <div className="progress-card-steps">
              <div className="is-complete"><i><Check size={12} /></i><span><b>Konsultasi</b><small>Kebutuhan disepakati</small></span></div>
              <div className="is-current"><i>02</i><span><b>Pengerjaan</b><small>Proses sedang berjalan</small></span></div>
              <div><i>03</i><span><b>Hasil & revisi</b><small>Siap ditinjau bersama</small></span></div>
            </div>
          </div>
        </section>

        <section className="faq-section section-wrap" id="faq">
          <div className="faq-heading"><div className="eyebrow"><span className="eyebrow-dot" /> {content.faq_eyebrow}</div><h2>{content.faq_title}<br /><span>{content.faq_highlight}</span></h2><p>{content.faq_description}</p><a className="text-link" href="#layanan">{content.faq_contact_label} <ArrowRight size={16} /></a></div>
          <div className="faq-list">
            {[1, 2, 3, 4, 5].map((number) => <details key={number}><summary>{content[`faq${number}_question`]}<span>+</span></summary><p>{content[`faq${number}_answer`]}</p></details>)}
          </div>
        </section>
      </main>

      <footer className="site-footer">
        <div className="footer-main"><a href="#beranda" className="brand"><img className="brand-logo" src={`${appBasePath}${siteSettings.logo_url}`} alt="" /><span className="brand-name">{siteSettings.brand_name.replace(/\s+/g, "").toLowerCase().startsWith("mimijoki") ? <>mimi<span>joki</span></> : siteSettings.brand_name}</span></a><p style={{ whiteSpace: "pre-line" }}>{content.footer_description}</p><a className="footer-social" href={whatsappUrl} target="_blank" rel="noreferrer" aria-label="Mulai konsultasi WhatsApp"><MessageCircle size={17} /></a></div>
        <div className="footer-links"><div><b>{content.footer_explore_label}</b><a href="#layanan">{content.nav_services}</a><a href="#cara-kerja">{content.nav_process}</a><a href="#tentang">{content.nav_about}</a></div><div><b>{content.footer_help_label}</b><a href="#faq">{content.nav_faq}</a><a href={whatsappUrl} target="_blank" rel="noreferrer">{content.cta_button_label}</a>{socialPlatforms.map(({ key, label }) => siteSettings.social_links[key] ? <a key={key} href={siteSettings.social_links[key]} target="_blank" rel="noreferrer">{label}</a> : null)}</div>{siteSettings.bank_info && !siteSettings.bank_info.toLowerCase().startsWith("silakan atur") && <div><b>{content.footer_payment_label}</b><p>{siteSettings.bank_info}</p></div>}</div>
        <div className="footer-bottom"><span>© {new Date().getFullYear()} {siteSettings.brand_name}. {content.footer_copyright}</span><span>{content.footer_closing} <span className="footer-heart">♥</span></span></div>
      </footer>

      {selectedPackage && <div className="modal-backdrop" onMouseDown={(event) => { if (event.target === event.currentTarget) closeOrder(); }}>
        <section className="order-modal" role="dialog" aria-modal="true" aria-labelledby="order-title">
          <button className="modal-close" onClick={closeOrder} aria-label={content.modal_close_label}><X size={19} /></button>
          <div className="eyebrow"><span className="eyebrow-dot" /> {content.modal_eyebrow}</div>
          <h2 id="order-title">{content.modal_title}</h2>
          <p className="modal-selected">{content.modal_selected_label} <b>{selectedPackage.name}</b> · {displayPrice(selectedPackage)}</p>
          <p className="modal-description">{content.modal_description}</p>
          <div className="modal-actions">
            <a className="button button-primary" href={`${appBasePath}/user/order_create.php?package_id=${selectedPackage.id}`}>{content.modal_button_label} <ArrowRight size={16} /></a>
            <a className="modal-register-link" href={`${appBasePath}/user/wa_consult.php?package_id=${selectedPackage.id}`}>Konsultasi via WhatsApp</a>
            <a className="modal-register-link" href={`${appBasePath}/register.php?next=${encodeURIComponent(`${appBasePath}/user/order_create.php?package_id=${selectedPackage.id}`)}`}>Belum punya akun? Daftar</a>
          </div>
          <small className="modal-disclaimer"><ShieldCheck size={14} /> Detail kebutuhanmu hanya digunakan untuk konsultasi.</small>
        </section>
      </div>}
      <SocialChatWidget settings={siteSettings} content={content} />
    </div>
  );
}

export default App;
