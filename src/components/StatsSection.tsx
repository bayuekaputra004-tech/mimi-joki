import { Users, Briefcase, Building2, TrendingUp } from "lucide-react";

export function StatsSection() {
  const stats = [
    {
      icon: Users,
      value: "15,420",
      label: "Pekerja Terdaftar",
      description: "Profesional terverifikasi",
      color: "bg-[#0A2540]"
    },
    {
      icon: Briefcase,
      value: "2,847",
      label: "Lowongan Aktif",
      description: "Peluang kerja baru",
      color: "bg-[#C6A300]"
    },
    {
      icon: Building2,
      value: "856",
      label: "Mitra Perusahaan",
      description: "Perusahaan terpercaya",
      color: "bg-[#0A2540]"
    },
    {
      icon: TrendingUp,
      value: "94%",
      label: "Tingkat Kepuasan",
      description: "Dari pengguna aktif",
      color: "bg-[#C6A300]"
    }
  ];

  return (
    <section className="py-20 bg-gray-50">
      <div className="container mx-auto px-6 lg:px-12">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
          {stats.map((stat, index) => {
            const Icon = stat.icon;
            return (
              <div
                key={index}
                className="bg-white rounded-2xl p-8 shadow-md hover:shadow-xl transition-all duration-300 border border-gray-100"
              >
                <div className="flex flex-col items-center text-center space-y-4">
                  <div className={`${stat.color} p-4 rounded-xl shadow-md`}>
                    <Icon className={`w-7 h-7 ${stat.color === 'bg-[#0A2540]' ? 'text-[#C6A300]' : 'text-white'}`} />
                  </div>
                  <div className="space-y-2">
                    <div className="text-[#0A2540]" style={{ fontSize: '2.25rem', fontWeight: 800, letterSpacing: '-0.02em', lineHeight: 1 }}>
                      {stat.value}
                    </div>
                    <div className="text-[#0A2540]" style={{ fontSize: '1.125rem', fontWeight: 600, letterSpacing: '-0.01em' }}>
                      {stat.label}
                    </div>
                    <p className="text-gray-600" style={{ fontSize: '0.9375rem', fontWeight: 400, letterSpacing: '0.005em' }}>
                      {stat.description}
                    </p>
                  </div>
                </div>
              </div>
            );
          })}
        </div>
      </div>
    </section>
  );
}