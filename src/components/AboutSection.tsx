import { Target, Eye, Award, Shield } from "lucide-react";
import { ImageWithFallback } from "./figma/ImageWithFallback";

export function AboutSection() {
  const features = [
    {
      icon: Target,
      title: "Misi Kami",
      description: "Memudahkan setiap orang menemukan peluang kerja paruh waktu yang sesuai dengan keahlian dan kebutuhan mereka."
    },
    {
      icon: Eye,
      title: "Visi Kami",
      description: "Menjadi platform terdepan yang menghubungkan talenta profesional dengan peluang kerja berkualitas."
    },
    {
      icon: Award,
      title: "Profesional",
      description: "Semua pekerja telah diverifikasi dan memiliki kualifikasi yang sesuai dengan bidangnya."
    },
    {
      icon: Shield,
      title: "Terpercaya",
      description: "Sistem keamanan dan verifikasi yang ketat untuk melindungi semua pihak yang terlibat."
    }
  ];

  return (
    <section id="tentang" className="py-24 bg-white">
      <div className="container mx-auto px-6 lg:px-12">
        <div className="text-center mb-20">
          <h2 className="mb-5">Tentang Joom Kerja</h2>
          <p className="text-gray-600 max-w-3xl mx-auto text-lg leading-relaxed" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
            Platform terpercaya yang menghubungkan pekerja profesional paruh waktu dengan perusahaan 
            dan individu yang membutuhkan tenaga kerja berkualitas tinggi.
          </p>
        </div>

        <div className="grid lg:grid-cols-2 gap-16 items-center mb-20">
          <div className="relative">
            <div className="absolute -inset-4 bg-[#C6A300] rounded-3xl opacity-10 blur-xl"></div>
            <ImageWithFallback
              src="https://images.unsplash.com/photo-1622131815526-eaae1e615381?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxtb2Rlcm4lMjB3b3Jrc3BhY2UlMjBsYXB0b3B8ZW58MXx8fHwxNzYyODg2ODg1fDA&ixlib=rb-4.1.0&q=80&w=1080&utm_source=figma&utm_medium=referral"
              alt="Modern workspace"
              className="relative rounded-3xl shadow-2xl w-full h-[450px] object-cover"
            />
          </div>

          <div className="space-y-8">
            <h3>
              Mengapa Memilih Joom Kerja?
            </h3>
            <p className="text-gray-700 leading-relaxed" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
              Kami memahami bahwa menemukan pekerjaan paruh waktu yang tepat atau pekerja profesional 
              yang berkualitas bisa menjadi tantangan. Joom Kerja hadir untuk menjembatani kebutuhan 
              tersebut dengan solusi yang efisien dan terpercaya.
            </p>
            <div className="space-y-5">
              <div className="flex items-start gap-4">
                <div className="bg-[#C6A300] p-2.5 rounded-xl mt-1 flex-shrink-0">
                  <svg className="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.5} d="M5 13l4 4L19 7" />
                  </svg>
                </div>
                <div className="space-y-1">
                  <div className="text-[#0A2540]" style={{ fontSize: '1.0625rem', fontWeight: 600, letterSpacing: '-0.01em' }}>Proses Cepat & Mudah</div>
                  <p className="text-gray-600 leading-relaxed" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>Sistem yang user-friendly dan efisien</p>
                </div>
              </div>
              <div className="flex items-start gap-4">
                <div className="bg-[#C6A300] p-2.5 rounded-xl mt-1 flex-shrink-0">
                  <svg className="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.5} d="M5 13l4 4L19 7" />
                  </svg>
                </div>
                <div className="space-y-1">
                  <div className="text-[#0A2540]" style={{ fontSize: '1.0625rem', fontWeight: 600, letterSpacing: '-0.01em' }}>Verifikasi Ketat</div>
                  <p className="text-gray-600 leading-relaxed" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>Setiap profil telah diverifikasi dengan teliti</p>
                </div>
              </div>
              <div className="flex items-start gap-4">
                <div className="bg-[#C6A300] p-2.5 rounded-xl mt-1 flex-shrink-0">
                  <svg className="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.5} d="M5 13l4 4L19 7" />
                  </svg>
                </div>
                <div className="space-y-1">
                  <div className="text-[#0A2540]" style={{ fontSize: '1.0625rem', fontWeight: 600, letterSpacing: '-0.01em' }}>Support 24/7</div>
                  <p className="text-gray-600 leading-relaxed" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>Tim support kami siap membantu kapan saja</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div className="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
          {features.map((feature, index) => {
            const Icon = feature.icon;
            return (
              <div
                key={index}
                className="bg-gradient-to-br from-[#0A2540] to-[#1a3d5e] rounded-2xl p-8 text-white shadow-lg hover:shadow-2xl transition-all duration-300"
              >
                <div className="bg-[#C6A300] w-14 h-14 rounded-xl flex items-center justify-center mb-5 shadow-md">
                  <Icon className="w-7 h-7 text-white" />
                </div>
                <h4 className="text-white mb-3">{feature.title}</h4>
                <p className="text-gray-300 leading-relaxed" style={{ fontSize: '0.9375rem', fontWeight: 400, letterSpacing: '0.005em' }}>{feature.description}</p>
              </div>
            );
          })}
        </div>
      </div>
    </section>
  );
}