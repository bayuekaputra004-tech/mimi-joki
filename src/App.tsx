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
type SiteSettings = {
  brand_name: string;
  official_whatsapp: string;
  instagram_handle: string;
  tiktok_handle: string;
  bank_info: string;
  livechat_greeting: string;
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

function SocialChatWidget({ settings }: { settings: SiteSettings }) {
  const [isOpen, setIsOpen] = useState(false);
  const [message, setMessage] = useState("");
  const phone = settings.official_whatsapp.replace(/\D/g, "");
  const waUrl = phone
    ? `https://wa.me/${phone}?text=${encodeURIComponent(message.trim() || settings.livechat_greeting)}`
    : "";

  return (
    <aside className="social-chat-widget" aria-label="Konsultasi dan sosial media MIMI JOKI">
      {isOpen && <section className="social-chat-panel" aria-label="Panel konsultasi WhatsApp">
        <div className="social-chat-heading">
          <span className="chat-online-dot" />
          <div><strong>Konsultasi dengan Mimi</strong><small>WhatsApp · balas sesuai jam operasional</small></div>
          <button type="button" onClick={() => setIsOpen(false)} aria-label="Tutup panel chat"><X size={17} /></button>
        </div>
        <p className="social-chat-greeting">{settings.livechat_greeting}</p>
        <label className="social-chat-label" htmlFor="quick-chat-message">Pesanmu</label>
        <textarea id="quick-chat-message" rows={3} maxLength={1000} value={message} onChange={(event) => setMessage(event.target.value)} placeholder="Ceritakan kebutuhanmu..." />
        {waUrl
          ? <a className="social-chat-send" href={waUrl} target="_blank" rel="noreferrer"><MessageCircle size={16} /> Kirim melalui WhatsApp</a>
          : <p className="social-chat-unavailable">Nomor WhatsApp belum tersedia. Silakan coba lagi nanti.</p>}
        <div className="social-chat-divider"><span>Ikuti kami</span></div>
        <div className="social-chat-links">
          {phone && <a href={`https://wa.me/${phone}`} target="_blank" rel="noreferrer" aria-label="WhatsApp"><MessageCircle /></a>}
          {socialPlatforms.map(({ key, label, icon: Icon }) => settings.social_links[key]
            ? <a key={key} href={settings.social_links[key]} target="_blank" rel="noreferrer" aria-label={label}><Icon /></a>
            : null)}
        </div>
      </section>}
      <button className="social-chat-toggle" type="button" onClick={() => setIsOpen(!isOpen)} aria-expanded={isOpen} aria-label={isOpen ? "Tutup konsultasi" : "Mulai konsultasi"}>
        {isOpen ? <X size={23} /> : <MessageCircle size={23} />}
        {!isOpen && <span>Konsultasi</span>}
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
            short: fallback?.short ?? entry.name,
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
        <span>Teman terbaik untuk perjalanan akademikmu</span>
        <a href={whatsappUrl} target="_blank" rel="noreferrer">Konsultasi WhatsApp <ArrowRight size={13} /></a>
      </div>

      <header className="site-header">
        <a href="#beranda" className="brand" aria-label="MIMI JOKI, beranda">
          <img className="brand-logo" src={`${appBasePath}/logo-mimi-joki.png`} alt="" />
          <span className="brand-name">{siteSettings.brand_name.replace(/\s+/g, "").toLowerCase().startsWith("mimijoki") ? <>mimi<span>joki</span></> : siteSettings.brand_name}</span>
        </a>
        <button className="mobile-menu-button" onClick={() => setMenuOpen(!menuOpen)} aria-label={menuOpen ? "Tutup menu" : "Buka menu"}>
          {menuOpen ? <X size={21} /> : <Menu size={21} />}
        </button>
        <nav className={menuOpen ? "main-nav is-open" : "main-nav"}>
          <a onClick={() => setMenuOpen(false)} href="#layanan">Layanan</a>
          <a onClick={() => setMenuOpen(false)} href="#cara-kerja">Cara kerja</a>
          <a onClick={() => setMenuOpen(false)} href="#tentang">Tentang kami</a>
          <a onClick={() => setMenuOpen(false)} href="#faq">FAQ</a>
          <a onClick={() => setMenuOpen(false)} href={`${appBasePath}/login.php`}>Masuk</a>
          <a className="nav-cta" onClick={() => setMenuOpen(false)} href={`${appBasePath}/register.php`}>Daftar <ArrowUpRight size={15} /></a>
        </nav>
      </header>

      <main>
        <section className="hero-section" id="beranda">
          <div className="hero-copy">
            <div className="eyebrow"><span className="eyebrow-dot" /> PARTNER AKADEMIK ANDALANMU</div>
            <h1>Ide hebatmu,<br /><span>jadi karya</span> yang nyata.</h1>
            <p className="hero-description">
              Dari olah data sampai persiapan sidang, Mimi siap menemani proses akademikmu dengan layanan yang teliti, personal, dan tepat waktu.
            </p>
            <div className="hero-actions">
              <a className="button button-primary" href="#layanan">Jelajahi layanan <ArrowRight size={17} /></a>
              <a className="button button-quiet" href="#cara-kerja"><span className="play-icon"><ArrowDown size={14} /></span> Kenali cara kerja</a>
            </div>
            <div className="hero-proof">
              <div className="avatar-stack" aria-hidden="true"><span>R</span><span>A</span><span>N</span><span>+</span></div>
              <div><strong>Teman belajar yang bisa diandalkan</strong><small>Proses transparan, hasil berkualitas</small></div>
            </div>
          </div>

          <div className="hero-art poster-art">
            <a href={`${appBasePath}/poster-mimi-joki.png`} target="_blank" rel="noreferrer" aria-label="Buka poster layanan MIMI JOKI ukuran penuh">
              <img src={`${appBasePath}/poster-mimi-joki.png`} alt="Poster layanan MIMI JOKI: layanan skripsi, olah data statistik, pembuatan presentasi, formatting dokumen, tugas kuliah, harga, revisi, dan kontak WhatsApp" />
            </a>
          </div>
          <a className="scroll-cue" href="#layanan"><span /> SCROLL UNTUK JELAJAHI</a>
        </section>

        <section className="trust-strip" aria-label="Keunggulan layanan">
          <div><ShieldCheck /><span><b>Privasi terjaga</b><small>Data dan diskusimu aman</small></span></div>
          <div><Clock3 /><span><b>Tepat waktu</b><small>Timeline jelas sejak awal</small></span></div>
          <div><MessageCircle /><span><b>Komunikasi mudah</b><small>Update progres berkala</small></span></div>
          <div><Check /><span><b>Revisi tersedia</b><small>Sesuai kuota tiap paket</small></span></div>
        </section>

        <section className="services-section section-wrap" id="layanan">
          <div className="section-heading">
            <div><div className="eyebrow"><span className="eyebrow-dot" /> PILIH YANG KAMU BUTUHKAN</div><h2>Bantuan yang pas,<br /><span>di setiap langkah.</span></h2></div>
            <p>Setiap perjalanan punya tantangan berbeda. Pilih layanan yang paling sesuai, lalu ceritakan kebutuhanmu ke Mimi.</p>
          </div>
          <div className="category-list" role="tablist" aria-label="Filter kategori layanan">
            <button className={activeCategory === "all" ? "category-chip active" : "category-chip"} onClick={() => setActiveCategory("all")} role="tab" aria-selected={activeCategory === "all"}>Semua layanan <span>{catalogPackages.length}</span></button>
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
          <p className="pricing-note">{catalogWarning || "Harga dapat menyesuaikan tingkat kesulitan dan kebutuhan. Konsultasi dulu, gratis kok."}</p>
        </section>

        <section className="process-section" id="cara-kerja">
          <div className="section-wrap">
            <div className="process-intro"><div className="eyebrow"><span className="eyebrow-dot" /> GAMPANG, KAN?</div><h2>Mulai dari cerita,<br /><span>selesai dengan lega.</span></h2><p>Nggak perlu bingung harus mulai dari mana. Kami temani langkah demi langkah.</p></div>
            <div className="steps-grid">
              <article className="step-card"><div className="step-number">01<span>.</span></div><div className="step-illustration step-chat"><MessageCircle size={25} /><i /><i /><i /></div><h3>Ceritakan kebutuhanmu</h3><p>Pilih layanan, sampaikan detail tugas, deadline, dan ekspektasimu.</p></article>
              <article className="step-card"><div className="step-number">02<span>.</span></div><div className="step-illustration step-check"><FileCheck2 size={26} /><span><Check size={13} /></span></div><h3>Sepakati detail & harga</h3><p>Kami bantu tentukan paket, estimasi pengerjaan, dan biaya yang transparan.</p></article>
              <article className="step-card"><div className="step-number">03<span>.</span></div><div className="step-illustration step-finish"><Sparkles size={26} /><span>✓</span></div><h3>Terima hasil terbaik</h3><p>Pantau progres, berikan masukan, dan terima hasil sesuai kesepakatan.</p></article>
            </div>
          </div>
        </section>

        <section className="about-section section-wrap" id="tentang">
          <div className="about-stamp"><span>m.</span><small>YOUR ACADEMIC<br />BUDDY</small></div>
          <div className="about-copy"><div className="eyebrow"><span className="eyebrow-dot" /> KENALAN DENGAN MIMI</div><h2>Kamu tetap<br />jadi <span>tokoh utama.</span></h2><p>Mimi Joki hadir sebagai teman diskusi dan pendamping akademik—membantu merapikan ide, mengolah data, dan menyiapkan presentasi agar kamu bisa melangkah lebih percaya diri.</p><a href="#cara-kerja" className="text-link">Kenali proses kami <ArrowRight size={16} /></a></div>
          <div className="about-values"><div><span>01</span><b>Personal</b><p>Setiap kebutuhan didengar dan dibahas satu per satu.</p></div><div><span>02</span><b>Transparan</b><p>Detail biaya, waktu, dan revisi disepakati di awal.</p></div><div><span>03</span><b>Bertanggung jawab</b><p>Privasi dan komunikasi jadi bagian dari layanan.</p></div></div>
        </section>

        {testimonials.length > 0 && <section className="testimonials-section section-wrap" id="testimoni">
          <div className="section-heading">
            <div><div className="eyebrow"><span className="eyebrow-dot" /> CERITA DARI PELANGGAN</div><h2>Pengalaman yang<br /><span>dibagikan bersama.</span></h2></div>
            <p>Ulasan pelanggan yang telah menyelesaikan pesanan dan disetujui untuk ditampilkan.</p>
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
          <div className="cta-content"><div className="eyebrow"><span className="eyebrow-dot" /> SIAP MULAI?</div><h2>Deadline makin dekat?<br /><span>Jangan hadapi sendiri.</span></h2><p>Ceritakan kebutuhanmu. Kita cari solusi yang paling pas, bareng-bareng.</p><a className="button button-light" href={whatsappUrl} target="_blank" rel="noreferrer">Konsultasi WhatsApp <ArrowRight size={17} /></a></div>
          <div className="cta-doodle"><span>m.</span><i>✳</i><small>YOU’VE<br />GOT THIS!</small></div>
        </section>

        <section className="faq-section section-wrap" id="faq">
          <div className="faq-heading"><div className="eyebrow"><span className="eyebrow-dot" /> MASIH ADA PERTANYAAN?</div><h2>Yang sering<br /><span>ditanyain.</span></h2><p>Belum menemukan jawabannya? Mulai konsultasi dan ceritakan kebutuhanmu.</p><a className="text-link" href="#layanan">Hubungi Mimi <ArrowRight size={16} /></a></div>
          <div className="faq-list">
            <details><summary>Layanan apa saja yang tersedia?<span>+</span></summary><p>Mimi menyediakan bantuan skripsi dan tugas akhir, olah data statistik SPSS, pembuatan slide presentasi, formatting dokumen, serta tugas kuliah harian.</p></details>
            <details><summary>Bagaimana cara menentukan harga?<span>+</span></summary><p>Harga awal tercantum di katalog. Biaya final dikonfirmasi setelah kebutuhan, tingkat kesulitan, dan deadline dibahas bersama.</p></details>
            <details><summary>Apakah saya bisa meminta revisi?<span>+</span></summary><p>Setiap paket memiliki kuota revisi yang tercantum di detail layanan. Sampaikan catatanmu dalam periode pengerjaan yang disepakati.</p></details>
            <details><summary>Bagaimana dengan pembayaran?<span>+</span></summary><p>Skema pembayaran—termasuk opsi DP 50% atau pembayaran penuh—dibahas saat konfirmasi pesanan. Bukti pembayaran akan diverifikasi oleh admin.</p></details>
            <details><summary>Apakah data dan identitas saya aman?<span>+</span></summary><p>Privasi pelanggan kami jaga. Informasi tugas hanya digunakan untuk keperluan konsultasi dan pengerjaan pesanan.</p></details>
          </div>
        </section>
      </main>

      <footer className="site-footer">
        <div className="footer-main"><a href="#beranda" className="brand"><span className="brand-mark">m<span>.</span></span><span className="brand-name">{siteSettings.brand_name.replace(/\s+/g, "").toLowerCase().startsWith("mimijoki") ? <>mimi<span>joki</span></> : siteSettings.brand_name}</span></a><p>Menemani proses akademikmu,<br />satu langkah demi satu langkah.</p><a className="footer-social" href={whatsappUrl} target="_blank" rel="noreferrer" aria-label="Mulai konsultasi WhatsApp"><MessageCircle size={17} /></a></div>
        <div className="footer-links"><div><b>Jelajahi</b><a href="#layanan">Layanan</a><a href="#cara-kerja">Cara kerja</a><a href="#tentang">Tentang kami</a></div><div><b>Bantuan</b><a href="#faq">Pertanyaan umum</a><a href={whatsappUrl} target="_blank" rel="noreferrer">Konsultasi WhatsApp</a>{socialPlatforms.map(({ key, label }) => siteSettings.social_links[key] ? <a key={key} href={siteSettings.social_links[key]} target="_blank" rel="noreferrer">{label}</a> : null)}</div>{siteSettings.bank_info && !siteSettings.bank_info.toLowerCase().startsWith("silakan atur") && <div><b>Pembayaran</b><p>{siteSettings.bank_info}</p></div>}</div>
        <div className="footer-bottom"><span>© 2026 MIMI JOKI. Dibuat dengan sepenuh hati.</span><span>Belajar bareng, bertumbuh bareng <span className="footer-heart">♥</span></span></div>
      </footer>

      {selectedPackage && <div className="modal-backdrop" onMouseDown={(event) => { if (event.target === event.currentTarget) closeOrder(); }}>
        <section className="order-modal" role="dialog" aria-modal="true" aria-labelledby="order-title">
          <button className="modal-close" onClick={closeOrder} aria-label="Tutup"><X size={19} /></button>
          <div className="eyebrow"><span className="eyebrow-dot" /> MULAI KONSULTASI</div>
          <h2 id="order-title">Yuk, mulai pesan.</h2>
          <p className="modal-selected">Pilihanmu: <b>{selectedPackage.name}</b> · {displayPrice(selectedPackage)}</p>
          <p className="modal-description">Masuk atau buat akun pelanggan untuk mengisi brief, deadline, skema pembayaran, dan memantau progres pesananmu.</p>
          <div className="modal-actions">
            <a className="button button-primary" href={`${appBasePath}/user/order_create.php?package_id=${selectedPackage.id}`}>Lanjutkan pesanan <ArrowRight size={16} /></a>
            <a className="modal-register-link" href={`${appBasePath}/user/wa_consult.php?package_id=${selectedPackage.id}`}>Konsultasi via WhatsApp</a>
            <a className="modal-register-link" href={`${appBasePath}/register.php?next=${encodeURIComponent(`${appBasePath}/user/order_create.php?package_id=${selectedPackage.id}`)}`}>Belum punya akun? Daftar</a>
          </div>
          <small className="modal-disclaimer"><ShieldCheck size={14} /> Detail kebutuhanmu hanya digunakan untuk konsultasi.</small>
        </section>
      </div>}
      <SocialChatWidget settings={siteSettings} />
    </div>
  );
}

export default App;
