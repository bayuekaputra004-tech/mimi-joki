import { Button } from "./ui/button";
import { Mail, Phone, MapPin, Send } from "lucide-react";
import { useState } from "react";

export function ContactSection() {
  const [formData, setFormData] = useState({
    name: "",
    email: "",
    message: ""
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    // Handle form submission
    console.log("Form submitted:", formData);
  };

  return (
    <section id="kontak" className="py-24 bg-gray-50">
      <div className="container mx-auto px-6 lg:px-12">
        <div className="text-center mb-16">
          <h2 className="mb-5">Hubungi Kami</h2>
          <p className="text-gray-600 max-w-2xl mx-auto text-lg leading-relaxed" style={{ fontWeight: 400, letterSpacing: '0.005em' }}>
            Punya pertanyaan atau butuh bantuan? Tim kami siap membantu Anda
          </p>
        </div>

        <div className="grid lg:grid-cols-2 gap-12">
          {/* Contact Form */}
          <div className="bg-white rounded-2xl p-9 shadow-lg">
            <h3 className="mb-8">Kirim Pesan</h3>
            <form onSubmit={handleSubmit} className="space-y-6">
              <div>
                <label htmlFor="name" className="block text-[#0A2540] mb-3" style={{ fontSize: '0.9375rem', fontWeight: 600, letterSpacing: '-0.005em' }}>
                  Nama Lengkap
                </label>
                <input
                  type="text"
                  id="name"
                  value={formData.name}
                  onChange={(e) => setFormData({ ...formData, name: e.target.value })}
                  className="w-full px-5 py-3.5 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#C6A300] bg-white text-[#374151]"
                  style={{ fontWeight: 400, letterSpacing: '0.005em' }}
                  placeholder="Masukkan nama Anda"
                  required
                />
              </div>
              <div>
                <label htmlFor="email" className="block text-[#0A2540] mb-3" style={{ fontSize: '0.9375rem', fontWeight: 600, letterSpacing: '-0.005em' }}>
                  Email
                </label>
                <input
                  type="email"
                  id="email"
                  value={formData.email}
                  onChange={(e) => setFormData({ ...formData, email: e.target.value })}
                  className="w-full px-5 py-3.5 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#C6A300] bg-white text-[#374151]"
                  style={{ fontWeight: 400, letterSpacing: '0.005em' }}
                  placeholder="email@example.com"
                  required
                />
              </div>
              <div>
                <label htmlFor="message" className="block text-[#0A2540] mb-3" style={{ fontSize: '0.9375rem', fontWeight: 600, letterSpacing: '-0.005em' }}>
                  Pesan
                </label>
                <textarea
                  id="message"
                  value={formData.message}
                  onChange={(e) => setFormData({ ...formData, message: e.target.value })}
                  rows={5}
                  className="w-full px-5 py-3.5 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#C6A300] bg-white resize-none text-[#374151]"
                  style={{ fontWeight: 400, letterSpacing: '0.005em', lineHeight: 1.7 }}
                  placeholder="Tulis pesan Anda di sini..."
                  required
                />
              </div>
              <Button 
                type="submit"
                className="w-full bg-[#C6A300] hover:bg-[#9d8000] text-white rounded-xl py-6 shadow-md"
              >
                <Send className="w-5 h-5 mr-2" />
                Kirim Pesan
              </Button>
            </form>
          </div>

          {/* Contact Info */}
          <div className="space-y-6">
            <div className="bg-gradient-to-br from-[#0A2540] to-[#1a3d5e] rounded-2xl p-9 text-white shadow-lg">
              <h3 className="text-white mb-8">Informasi Kontak</h3>
              <div className="space-y-6">
                <div className="flex items-start gap-4">
                  <div className="bg-[#C6A300] p-3.5 rounded-xl flex-shrink-0">
                    <Mail className="w-6 h-6 text-white" />
                  </div>
                  <div className="space-y-1">
                    <div className="text-gray-300" style={{ fontSize: '0.875rem', fontWeight: 500, letterSpacing: '0.01em' }}>Email</div>
                    <div className="text-white" style={{ fontSize: '1.0625rem', fontWeight: 600, letterSpacing: '-0.005em' }}>info@joomkerja.com</div>
                  </div>
                </div>
                <div className="flex items-start gap-4">
                  <div className="bg-[#C6A300] p-3.5 rounded-xl flex-shrink-0">
                    <Phone className="w-6 h-6 text-white" />
                  </div>
                  <div className="space-y-1">
                    <div className="text-gray-300" style={{ fontSize: '0.875rem', fontWeight: 500, letterSpacing: '0.01em' }}>Telepon / WhatsApp</div>
                    <div className="text-white" style={{ fontSize: '1.0625rem', fontWeight: 600, letterSpacing: '-0.005em' }}>+62 812-3456-7890</div>
                  </div>
                </div>
                <div className="flex items-start gap-4">
                  <div className="bg-[#C6A300] p-3.5 rounded-xl flex-shrink-0">
                    <MapPin className="w-6 h-6 text-white" />
                  </div>
                  <div className="space-y-1">
                    <div className="text-gray-300" style={{ fontSize: '0.875rem', fontWeight: 500, letterSpacing: '0.01em' }}>Alamat Kantor</div>
                    <div className="text-white leading-relaxed" style={{ fontSize: '1.0625rem', fontWeight: 600, letterSpacing: '-0.005em' }}>
                      Jl. Sudirman No. 123<br />
                      Jakarta Pusat, DKI Jakarta 10250
                    </div>
                  </div>
                </div>
              </div>
            </div>

            {/* Map */}
            <div className="bg-white rounded-2xl overflow-hidden shadow-lg">
              <div className="relative w-full h-64 bg-gray-200">
                <iframe
                  src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3966.521260322283!2d106.8195613!3d-6.1944491!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69f5d2e764b12d%3A0x3d2ad6e1e0e9bcc8!2sJl.%20Jenderal%20Sudirman%2C%20Jakarta!5e0!3m2!1sen!2sid!4v1234567890"
                  width="100%"
                  height="100%"
                  style={{ border: 0 }}
                  allowFullScreen
                  loading="lazy"
                  referrerPolicy="no-referrer-when-downgrade"
                  title="Office Location"
                ></iframe>
              </div>
            </div>

            {/* Business Hours */}
            <div className="bg-white rounded-2xl p-7 shadow-lg">
              <h4 className="mb-5">Jam Operasional</h4>
              <div className="space-y-3">
                <div className="flex justify-between items-center text-gray-700">
                  <span style={{ fontWeight: 400, letterSpacing: '0.005em' }}>Senin - Jumat</span>
                  <span style={{ fontWeight: 600, letterSpacing: '-0.005em' }}>09:00 - 18:00 WIB</span>
                </div>
                <div className="flex justify-between items-center text-gray-700">
                  <span style={{ fontWeight: 400, letterSpacing: '0.005em' }}>Sabtu</span>
                  <span style={{ fontWeight: 600, letterSpacing: '-0.005em' }}>09:00 - 15:00 WIB</span>
                </div>
                <div className="flex justify-between items-center text-gray-700">
                  <span style={{ fontWeight: 400, letterSpacing: '0.005em' }}>Minggu</span>
                  <span style={{ fontWeight: 600, letterSpacing: '-0.005em' }}>Tutup</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}