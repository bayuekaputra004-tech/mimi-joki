import { Button } from "./ui/button";
import { Search, Building2 } from "lucide-react";
import { ImageWithFallback } from "./figma/ImageWithFallback";

export function HeroSection() {
  return (
    <section id="beranda" className="relative bg-gradient-to-br from-[#0A2540] via-[#1a3d5e] to-[#0A2540] text-white overflow-hidden">
      {/* Background Pattern */}
      <div className="absolute inset-0 opacity-10">
        <div className="absolute inset-0" style={{
          backgroundImage: 'radial-gradient(circle at 2px 2px, white 1px, transparent 0)',
          backgroundSize: '40px 40px'
        }}></div>
      </div>

      <div className="container mx-auto px-6 lg:px-12 py-24 lg:py-32 relative z-10">
        <div className="grid lg:grid-cols-2 gap-16 items-center">
          {/* Left Content */}
          <div className="space-y-8">
            <div className="inline-flex items-center bg-[#C6A300] bg-opacity-20 border border-[#C6A300] rounded-full px-5 py-2.5">
              <span className="text-[#C6A300]" style={{ fontWeight: 600, letterSpacing: '0.01em' }}>Platform Pekerja Paruh Waktu #1 di Indonesia</span>
            </div>
            
            <h1 className="text-white leading-tight">
              Temukan Pekerjaan Paruh Waktu Profesional dengan Mudah!
            </h1>
            
            <p className="text-gray-300 text-lg leading-relaxed max-w-xl" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
              Joom Kerja menghubungkan ribuan pekerja profesional dengan perusahaan dan individu yang membutuhkan tenaga kerja berkualitas untuk proyek paruh waktu mereka.
            </p>

            <div className="flex flex-col sm:flex-row gap-4 pt-2">
              <Button 
                size="lg"
                className="bg-[#C6A300] hover:bg-[#9d8000] text-white rounded-xl px-8 py-6 shadow-lg"
              >
                <Search className="w-5 h-5 mr-2" />
                Cari Pekerjaan
              </Button>
              <Button 
                size="lg"
                variant="outline"
                className="border-2 border-[#C6A300] text-[#C6A300] hover:bg-[#C6A300] hover:text-white rounded-xl px-8 py-6 bg-transparent"
              >
                <Building2 className="w-5 h-5 mr-2" />
                Pasang Lowongan
              </Button>
            </div>

            {/* Stats */}
            <div className="grid grid-cols-3 gap-8 pt-8">
              <div className="space-y-1">
                <div className="text-[#C6A300]" style={{ fontSize: '2.5rem', fontWeight: 800, letterSpacing: '-0.02em', lineHeight: 1 }}>15K+</div>
                <div className="text-gray-300" style={{ fontWeight: 500, letterSpacing: '0.01em' }}>Pekerja Aktif</div>
              </div>
              <div className="space-y-1">
                <div className="text-[#C6A300]" style={{ fontSize: '2.5rem', fontWeight: 800, letterSpacing: '-0.02em', lineHeight: 1 }}>2.5K+</div>
                <div className="text-gray-300" style={{ fontWeight: 500, letterSpacing: '0.01em' }}>Lowongan</div>
              </div>
              <div className="space-y-1">
                <div className="text-[#C6A300]" style={{ fontSize: '2.5rem', fontWeight: 800, letterSpacing: '-0.02em', lineHeight: 1 }}>800+</div>
                <div className="text-gray-300" style={{ fontWeight: 500, letterSpacing: '0.01em' }}>Perusahaan</div>
              </div>
            </div>
          </div>

          {/* Right Image */}
          <div className="relative hidden lg:block">
            <div className="absolute -inset-4 bg-[#C6A300] rounded-3xl opacity-20 blur-2xl"></div>
            <ImageWithFallback
              src="https://images.unsplash.com/photo-1758518729685-f88df7890776?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxwcm9mZXNzaW9uYWwlMjBvZmZpY2UlMjB0ZWFtJTIwbWVldGluZ3xlbnwxfHx8fDE3NjI4NDI5ODB8MA&ixlib=rb-4.1.0&q=80&w=1080&utm_source=figma&utm_medium=referral"
              alt="Professional team"
              className="relative rounded-3xl shadow-2xl w-full h-[500px] object-cover"
            />
          </div>
        </div>
      </div>
    </section>
  );
}