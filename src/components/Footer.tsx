import { Briefcase, Facebook, Instagram, Linkedin, Twitter } from "lucide-react";

export function Footer() {
  return (
    <footer className="bg-[#0A2540] text-white pt-20 pb-10">
      <div className="container mx-auto px-6 lg:px-12">
        <div className="grid md:grid-cols-2 lg:grid-cols-4 gap-10 mb-16">
          {/* Brand */}
          <div>
            <div className="flex items-center gap-2.5 mb-5">
              <div className="bg-[#C6A300] p-2.5 rounded-xl">
                <Briefcase className="w-6 h-6 text-white" />
              </div>
              <span className="text-white tracking-tight" style={{ fontSize: '1.5rem', fontWeight: 700 }}>
                Joom Kerja
              </span>
            </div>
            <p className="text-gray-300 mb-6 leading-relaxed" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
              Platform terpercaya untuk menemukan pekerjaan paruh waktu profesional dan pekerja berkualitas.
            </p>
            <div className="flex gap-3">
              <a href="#" className="bg-[#1a3d5e] hover:bg-[#C6A300] p-2.5 rounded-lg transition-colors">
                <Facebook className="w-5 h-5" />
              </a>
              <a href="#" className="bg-[#1a3d5e] hover:bg-[#C6A300] p-2.5 rounded-lg transition-colors">
                <Instagram className="w-5 h-5" />
              </a>
              <a href="#" className="bg-[#1a3d5e] hover:bg-[#C6A300] p-2.5 rounded-lg transition-colors">
                <Twitter className="w-5 h-5" />
              </a>
              <a href="#" className="bg-[#1a3d5e] hover:bg-[#C6A300] p-2.5 rounded-lg transition-colors">
                <Linkedin className="w-5 h-5" />
              </a>
            </div>
          </div>

          {/* Untuk Pekerja */}
          <div>
            <h4 className="text-white mb-5">Untuk Pekerja</h4>
            <ul className="space-y-3">
              <li>
                <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
                  Cari Pekerjaan
                </a>
              </li>
              <li>
                <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
                  Daftar Sebagai Pekerja
                </a>
              </li>
              <li>
                <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
                  Panduan Pekerja
                </a>
              </li>
              <li>
                <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
                  Tips Karir
                </a>
              </li>
              <li>
                <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
                  FAQ Pekerja
                </a>
              </li>
            </ul>
          </div>

          {/* Untuk Perusahaan */}
          <div>
            <h4 className="text-white mb-5">Untuk Perusahaan</h4>
            <ul className="space-y-3">
              <li>
                <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
                  Pasang Lowongan
                </a>
              </li>
              <li>
                <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
                  Daftar Sebagai Perusahaan
                </a>
              </li>
              <li>
                <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
                  Paket Berlangganan
                </a>
              </li>
              <li>
                <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
                  Panduan Perusahaan
                </a>
              </li>
              <li>
                <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
                  FAQ Perusahaan
                </a>
              </li>
            </ul>
          </div>

          {/* Perusahaan */}
          <div>
            <h4 className="text-white mb-5">Perusahaan</h4>
            <ul className="space-y-3">
              <li>
                <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
                  Tentang Kami
                </a>
              </li>
              <li>
                <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
                  Karir
                </a>
              </li>
              <li>
                <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
                  Blog
                </a>
              </li>
              <li>
                <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
                  Hubungi Kami
                </a>
              </li>
              <li>
                <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
                  Kebijakan Privasi
                </a>
              </li>
            </ul>
          </div>
        </div>

        <div className="border-t border-gray-700 pt-8">
          <div className="flex flex-col md:flex-row justify-between items-center gap-4">
            <p className="text-gray-300 text-center md:text-left" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
              © 2025 Joom Kerja. All rights reserved.
            </p>
            <div className="flex gap-8">
              <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontSize: '0.9375rem', fontWeight: 400, letterSpacing: '0.005em' }}>
                Syarat & Ketentuan
              </a>
              <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontSize: '0.9375rem', fontWeight: 400, letterSpacing: '0.005em' }}>
                Kebijakan Privasi
              </a>
              <a href="#" className="text-gray-300 hover:text-[#C6A300] transition-colors" style={{ fontSize: '0.9375rem', fontWeight: 400, letterSpacing: '0.005em' }}>
                Pusat Bantuan
              </a>
            </div>
          </div>
        </div>
      </div>
    </footer>
  );
}