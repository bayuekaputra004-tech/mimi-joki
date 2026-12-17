import { Button } from "./ui/button";
import { MapPin, Clock, DollarSign, Briefcase } from "lucide-react";
import { useState } from "react";

export function JobListingsSection() {
  const [selectedCategory, setSelectedCategory] = useState("Semua");
  const [selectedLocation, setSelectedLocation] = useState("Semua Lokasi");

  const categories = ["Semua", "IT & Programming", "Desain", "Marketing", "Admin", "Customer Service"];
  const locations = ["Semua Lokasi", "Jakarta", "Bandung", "Surabaya", "Yogyakarta", "Bali"];

  const jobs = [
    {
      title: "Web Developer",
      company: "Tech Innovate Indonesia",
      location: "Jakarta",
      salary: "Rp 5.000.000 - 8.000.000/bulan",
      hours: "Part Time - 20 jam/minggu",
      category: "IT & Programming",
      type: "Remote"
    },
    {
      title: "Graphic Designer",
      company: "Creative Studio",
      location: "Bandung",
      salary: "Rp 4.000.000 - 6.500.000/bulan",
      hours: "Part Time - 25 jam/minggu",
      category: "Desain",
      type: "Hybrid"
    },
    {
      title: "Digital Marketing Specialist",
      company: "Marketing Pro Agency",
      location: "Jakarta",
      salary: "Rp 4.500.000 - 7.000.000/bulan",
      hours: "Part Time - 30 jam/minggu",
      category: "Marketing",
      type: "On-site"
    },
    {
      title: "Content Writer",
      company: "Media Digital Corp",
      location: "Yogyakarta",
      salary: "Rp 3.500.000 - 5.500.000/bulan",
      hours: "Part Time - 20 jam/minggu",
      category: "Marketing",
      type: "Remote"
    },
    {
      title: "UI/UX Designer",
      company: "Design Hub",
      location: "Bali",
      salary: "Rp 5.500.000 - 8.500.000/bulan",
      hours: "Part Time - 25 jam/minggu",
      category: "Desain",
      type: "Remote"
    },
    {
      title: "Customer Support",
      company: "Service Excellence Ltd",
      location: "Surabaya",
      salary: "Rp 3.000.000 - 4.500.000/bulan",
      hours: "Part Time - 20 jam/minggu",
      category: "Customer Service",
      type: "On-site"
    }
  ];

  const filteredJobs = jobs.filter(job => {
    const categoryMatch = selectedCategory === "Semua" || job.category === selectedCategory;
    const locationMatch = selectedLocation === "Semua Lokasi" || job.location === selectedLocation;
    return categoryMatch && locationMatch;
  });

  return (
    <section id="lowongan" className="py-24 bg-gray-50">
      <div className="container mx-auto px-6 lg:px-12">
        <div className="text-center mb-16">
          <h2 className="mb-5">Lowongan Pekerjaan Terbaru</h2>
          <p className="text-gray-600 max-w-2xl mx-auto text-lg leading-relaxed" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
            Temukan pekerjaan paruh waktu yang sesuai dengan keahlian dan minat Anda
          </p>
        </div>

        {/* Filters */}
        <div className="bg-white rounded-2xl p-8 shadow-md mb-10">
          <div className="grid md:grid-cols-2 gap-6">
            <div>
              <label className="block text-[#0A2540] mb-3" style={{ fontSize: '0.9375rem', fontWeight: 600, letterSpacing: '-0.005em' }}>Kategori Pekerjaan</label>
              <select
                value={selectedCategory}
                onChange={(e) => setSelectedCategory(e.target.value)}
                className="w-full px-5 py-3.5 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#C6A300] bg-white text-[#374151]"
                style={{ fontWeight: 500, letterSpacing: '0.005em' }}
              >
                {categories.map((cat) => (
                  <option key={cat} value={cat}>{cat}</option>
                ))}
              </select>
            </div>
            <div>
              <label className="block text-[#0A2540] mb-3" style={{ fontSize: '0.9375rem', fontWeight: 600, letterSpacing: '-0.005em' }}>Lokasi</label>
              <select
                value={selectedLocation}
                onChange={(e) => setSelectedLocation(e.target.value)}
                className="w-full px-5 py-3.5 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#C6A300] bg-white text-[#374151]"
                style={{ fontWeight: 500, letterSpacing: '0.005em' }}
              >
                {locations.map((loc) => (
                  <option key={loc} value={loc}>{loc}</option>
                ))}
              </select>
            </div>
          </div>
        </div>

        {/* Job Cards */}
        <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
          {filteredJobs.map((job, index) => (
            <div
              key={index}
              className="bg-white rounded-2xl p-7 shadow-md hover:shadow-xl transition-all duration-300 border border-gray-100 flex flex-col"
            >
              <div className="mb-5">
                <div className="flex items-start justify-between mb-3">
                  <h4 className="flex-1 pr-2">{job.title}</h4>
                  <span className="bg-[#C6A300] bg-opacity-10 text-[#C6A300] px-3 py-1.5 rounded-lg flex-shrink-0" style={{ fontSize: '0.8125rem', fontWeight: 600, letterSpacing: '0.01em' }}>
                    {job.type}
                  </span>
                </div>
                <p className="text-gray-700" style={{ fontWeight: 500, letterSpacing: '0.005em' }}>{job.company}</p>
              </div>

              <div className="space-y-3 mb-6 flex-grow">
                <div className="flex items-center gap-3 text-gray-600">
                  <MapPin className="w-4 h-4 text-[#C6A300] flex-shrink-0" />
                  <span style={{ fontSize: '0.9375rem', fontWeight: 400, letterSpacing: '0.005em' }}>{job.location}</span>
                </div>
                <div className="flex items-center gap-3 text-gray-600">
                  <DollarSign className="w-4 h-4 text-[#C6A300] flex-shrink-0" />
                  <span style={{ fontSize: '0.9375rem', fontWeight: 400, letterSpacing: '0.005em' }}>{job.salary}</span>
                </div>
                <div className="flex items-center gap-3 text-gray-600">
                  <Clock className="w-4 h-4 text-[#C6A300] flex-shrink-0" />
                  <span style={{ fontSize: '0.9375rem', fontWeight: 400, letterSpacing: '0.005em' }}>{job.hours}</span>
                </div>
                <div className="flex items-center gap-3 text-gray-600">
                  <Briefcase className="w-4 h-4 text-[#C6A300] flex-shrink-0" />
                  <span style={{ fontSize: '0.9375rem', fontWeight: 400, letterSpacing: '0.005em' }}>{job.category}</span>
                </div>
              </div>

              <Button 
                className="w-full bg-[#C6A300] hover:bg-[#9d8000] text-white rounded-xl shadow-md py-6"
              >
                Lamar Sekarang
              </Button>
            </div>
          ))}
        </div>

        <div className="text-center mt-14">
          <Button 
            variant="outline"
            className="border-2 border-[#0A2540] text-[#0A2540] hover:bg-[#0A2540] hover:text-white rounded-xl px-10 py-6"
            size="lg"
          >
            Lihat Semua Lowongan
          </Button>
        </div>
      </div>
    </section>
  );
}