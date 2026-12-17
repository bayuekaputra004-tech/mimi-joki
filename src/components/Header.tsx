import { Briefcase, Menu, X } from "lucide-react";
import { Button } from "./ui/button";
import { useState } from "react";

export function Header() {
  const [isMenuOpen, setIsMenuOpen] = useState(false);

  return (
    <header className="bg-white border-b border-gray-200 sticky top-0 z-50 shadow-sm">
      <div className="container mx-auto px-6 lg:px-12">
        <div className="flex items-center justify-between h-24">
          {/* Logo */}
          <div className="flex items-center gap-3">
            <div className="bg-[#0A2540] p-2.5 rounded-xl">
              <Briefcase className="w-6 h-6 text-[#C6A300]" />
            </div>
            <span className="text-[#0A2540] tracking-tight" style={{ fontSize: '1.5rem', fontWeight: 700 }}>
              Joom Kerja
            </span>
          </div>

          {/* Desktop Navigation */}
          <nav className="hidden md:flex items-center gap-10">
            <a href="#beranda" className="text-[#374151] hover:text-[#0A2540] transition-colors" style={{ fontWeight: 500, letterSpacing: '0.005em' }}>
              Beranda
            </a>
            <a href="#tentang" className="text-[#374151] hover:text-[#0A2540] transition-colors" style={{ fontWeight: 500, letterSpacing: '0.005em' }}>
              Tentang Kami
            </a>
            <a href="#lowongan" className="text-[#374151] hover:text-[#0A2540] transition-colors" style={{ fontWeight: 500, letterSpacing: '0.005em' }}>
              Lowongan
            </a>
            <a href="#kontak" className="text-[#374151] hover:text-[#0A2540] transition-colors" style={{ fontWeight: 500, letterSpacing: '0.005em' }}>
              Kontak
            </a>
          </nav>

          {/* Desktop CTA Buttons */}
          <div className="hidden md:flex items-center gap-4">
            <Button 
              variant="ghost" 
              className="text-[#0A2540] hover:bg-gray-100 px-5"
            >
              Login
            </Button>
            <Button 
              className="bg-[#C6A300] hover:bg-[#9d8000] text-white rounded-xl px-6 shadow-md"
            >
              Cari Pekerjaan
            </Button>
            <Button 
              className="bg-[#0A2540] hover:bg-[#051629] text-[#C6A300] rounded-xl px-6 shadow-md"
            >
              Pasang Lowongan
            </Button>
          </div>

          {/* Mobile Menu Button */}
          <button
            className="md:hidden p-2 text-gray-700"
            onClick={() => setIsMenuOpen(!isMenuOpen)}
          >
            {isMenuOpen ? <X className="w-6 h-6" /> : <Menu className="w-6 h-6" />}
          </button>
        </div>

        {/* Mobile Menu */}
        {isMenuOpen && (
          <div className="md:hidden py-4 border-t border-gray-200">
            <nav className="flex flex-col gap-4">
              <a href="#beranda" className="text-gray-700 hover:text-[#0A2540] transition-colors py-2">
                Beranda
              </a>
              <a href="#tentang" className="text-gray-700 hover:text-[#0A2540] transition-colors py-2">
                Tentang Kami
              </a>
              <a href="#lowongan" className="text-gray-700 hover:text-[#0A2540] transition-colors py-2">
                Lowongan
              </a>
              <a href="#kontak" className="text-gray-700 hover:text-[#0A2540] transition-colors py-2">
                Kontak
              </a>
              <div className="flex flex-col gap-2 pt-4">
                <Button variant="ghost" className="text-[#0A2540] w-full">
                  Login
                </Button>
                <Button className="bg-[#C6A300] hover:bg-[#9d8000] text-white rounded-xl w-full">
                  Cari Pekerjaan
                </Button>
                <Button className="bg-[#0A2540] hover:bg-[#051629] text-[#C6A300] rounded-xl w-full">
                  Pasang Lowongan
                </Button>
              </div>
            </nav>
          </div>
        )}
      </div>
    </header>
  );
}