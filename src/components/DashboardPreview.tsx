import { BarChart3, Users, FileText, Calendar, TrendingUp, CheckCircle } from "lucide-react";

export function DashboardPreview() {
  return (
    <section className="py-24 bg-white">
      <div className="container mx-auto px-6 lg:px-12">
        <div className="text-center mb-16">
          <h2 className="mb-5">Dashboard Intuitif & Powerful</h2>
          <p className="text-gray-600 max-w-2xl mx-auto text-lg leading-relaxed" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
            Kelola pekerjaan dan lowongan Anda dengan mudah melalui dashboard yang dirancang khusus
          </p>
        </div>

        <div className="grid lg:grid-cols-2 gap-10">
          {/* Worker Dashboard */}
          <div className="space-y-6">
            <h3 className="mb-8">Dashboard Pekerja</h3>
            
            <div className="bg-gradient-to-br from-[#0A2540] to-[#1a3d5e] rounded-2xl p-8 text-white shadow-xl">
              <div className="flex items-center justify-between mb-6">
                <div className="space-y-2">
                  <p className="text-gray-300" style={{ fontSize: '0.9375rem', fontWeight: 500, letterSpacing: '0.005em' }}>Total Pendapatan Bulan Ini</p>
                  <div className="text-white" style={{ fontSize: '2.25rem', fontWeight: 800, letterSpacing: '-0.02em', lineHeight: 1 }}>Rp 12.500.000</div>
                </div>
                <div className="bg-[#C6A300] p-4 rounded-xl flex-shrink-0">
                  <TrendingUp className="w-8 h-8 text-white" />
                </div>
              </div>
              <div className="flex items-center gap-2 text-[#C6A300]">
                <TrendingUp className="w-4 h-4" />
                <span style={{ fontSize: '0.9375rem', fontWeight: 600, letterSpacing: '0.005em' }}>+15% dari bulan lalu</span>
              </div>
            </div>

            <div className="grid grid-cols-2 gap-6">
              <div className="bg-white border-2 border-gray-200 rounded-2xl p-6 shadow-md">
                <div className="flex items-center gap-3 mb-3">
                  <div className="bg-[#C6A300] bg-opacity-10 p-3 rounded-xl">
                    <FileText className="w-6 h-6 text-[#C6A300]" />
                  </div>
                </div>
                <div className="space-y-1">
                  <div className="text-[#0A2540]" style={{ fontSize: '2rem', fontWeight: 800, letterSpacing: '-0.02em', lineHeight: 1 }}>24</div>
                  <p className="text-gray-600" style={{ fontSize: '0.9375rem', fontWeight: 500, letterSpacing: '0.005em' }}>Lamaran Aktif</p>
                </div>
              </div>
              <div className="bg-white border-2 border-gray-200 rounded-2xl p-6 shadow-md">
                <div className="flex items-center gap-3 mb-3">
                  <div className="bg-[#C6A300] bg-opacity-10 p-3 rounded-xl">
                    <CheckCircle className="w-6 h-6 text-[#C6A300]" />
                  </div>
                </div>
                <div className="space-y-1">
                  <div className="text-[#0A2540]" style={{ fontSize: '2rem', fontWeight: 800, letterSpacing: '-0.02em', lineHeight: 1 }}>18</div>
                  <p className="text-gray-600" style={{ fontSize: '0.9375rem', fontWeight: 500, letterSpacing: '0.005em' }}>Pekerjaan Selesai</p>
                </div>
              </div>
            </div>

            <div className="bg-white border-2 border-gray-200 rounded-2xl p-7 shadow-md">
              <h4 className="mb-5">Pekerjaan Terbaru</h4>
              <div className="space-y-4">
                {[
                  { title: "Web Development Project", company: "Tech Co.", status: "In Progress" },
                  { title: "Logo Design", company: "Creative Agency", status: "Review" },
                  { title: "Content Writing", company: "Media Corp", status: "Completed" }
                ].map((job, index) => (
                  <div key={index} className="flex items-center justify-between p-4 bg-gray-50 rounded-xl">
                    <div className="space-y-1">
                      <div className="text-[#0A2540]" style={{ fontSize: '1rem', fontWeight: 600, letterSpacing: '-0.005em' }}>{job.title}</div>
                      <p className="text-gray-600" style={{ fontSize: '0.875rem', fontWeight: 400, letterSpacing: '0.005em' }}>{job.company}</p>
                    </div>
                    <span className={`px-3.5 py-1.5 rounded-lg ${
                      job.status === "Completed" ? "bg-green-100 text-green-700" :
                      job.status === "In Progress" ? "bg-blue-100 text-blue-700" :
                      "bg-yellow-100 text-yellow-700"
                    }`} style={{ fontSize: '0.8125rem', fontWeight: 600, letterSpacing: '0.01em' }}>
                      {job.status}
                    </span>
                  </div>
                ))}
              </div>
            </div>
          </div>

          {/* Company Dashboard */}
          <div className="space-y-6">
            <h3 className="mb-8">Dashboard Perusahaan</h3>
            
            <div className="bg-gradient-to-br from-[#C6A300] to-[#9d8000] rounded-2xl p-8 text-white shadow-xl">
              <div className="flex items-center justify-between mb-6">
                <div className="space-y-2">
                  <p className="text-gray-100" style={{ fontSize: '0.9375rem', fontWeight: 500, letterSpacing: '0.005em' }}>Total Lowongan Aktif</p>
                  <div className="text-white" style={{ fontSize: '2.25rem', fontWeight: 800, letterSpacing: '-0.02em', lineHeight: 1 }}>42</div>
                </div>
                <div className="bg-white bg-opacity-20 p-4 rounded-xl flex-shrink-0">
                  <BarChart3 className="w-8 h-8 text-white" />
                </div>
              </div>
              <div className="flex items-center gap-2 text-white">
                <Users className="w-4 h-4" />
                <span style={{ fontSize: '0.9375rem', fontWeight: 600, letterSpacing: '0.005em' }}>1,248 pelamar bulan ini</span>
              </div>
            </div>

            <div className="grid grid-cols-2 gap-6">
              <div className="bg-white border-2 border-gray-200 rounded-2xl p-6 shadow-md">
                <div className="flex items-center gap-3 mb-3">
                  <div className="bg-[#0A2540] bg-opacity-10 p-3 rounded-xl">
                    <Users className="w-6 h-6 text-[#0A2540]" />
                  </div>
                </div>
                <div className="space-y-1">
                  <div className="text-[#0A2540]" style={{ fontSize: '2rem', fontWeight: 800, letterSpacing: '-0.02em', lineHeight: 1 }}>186</div>
                  <p className="text-gray-600" style={{ fontSize: '0.9375rem', fontWeight: 500, letterSpacing: '0.005em' }}>Total Pelamar</p>
                </div>
              </div>
              <div className="bg-white border-2 border-gray-200 rounded-2xl p-6 shadow-md">
                <div className="flex items-center gap-3 mb-3">
                  <div className="bg-[#0A2540] bg-opacity-10 p-3 rounded-xl">
                    <Calendar className="w-6 h-6 text-[#0A2540]" />
                  </div>
                </div>
                <div className="space-y-1">
                  <div className="text-[#0A2540]" style={{ fontSize: '2rem', fontWeight: 800, letterSpacing: '-0.02em', lineHeight: 1 }}>12</div>
                  <p className="text-gray-600" style={{ fontSize: '0.9375rem', fontWeight: 500, letterSpacing: '0.005em' }}>Interview Minggu Ini</p>
                </div>
              </div>
            </div>

            <div className="bg-white border-2 border-gray-200 rounded-2xl p-7 shadow-md">
              <h4 className="mb-5">Lowongan Populer</h4>
              <div className="space-y-4">
                {[
                  { title: "Senior Web Developer", applicants: 48, status: "Active" },
                  { title: "UI/UX Designer", applicants: 35, status: "Active" },
                  { title: "Marketing Specialist", applicants: 28, status: "Closed" }
                ].map((job, index) => (
                  <div key={index} className="flex items-center justify-between p-4 bg-gray-50 rounded-xl">
                    <div className="space-y-1">
                      <div className="text-[#0A2540]" style={{ fontSize: '1rem', fontWeight: 600, letterSpacing: '-0.005em' }}>{job.title}</div>
                      <p className="text-gray-600" style={{ fontSize: '0.875rem', fontWeight: 400, letterSpacing: '0.005em' }}>{job.applicants} pelamar</p>
                    </div>
                    <span className={`px-3.5 py-1.5 rounded-lg ${
                      job.status === "Active" ? "bg-green-100 text-green-700" : "bg-gray-100 text-gray-700"
                    }`} style={{ fontSize: '0.8125rem', fontWeight: 600, letterSpacing: '0.01em' }}>
                      {job.status}
                    </span>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}