import React, { useMemo, useState } from 'react';
import { Search, ChevronDown, Headphones } from 'lucide-react';
import { INITIAL_FAQS } from '../data/mockData';
import { useApp } from '../context/AppContext';
import { Modal } from '../components/Modal';

export const HelpFAQPage: React.FC = () => {
  const { showToast } = useApp();
  const [query, setQuery] = useState('');
  const [openId, setOpenId] = useState<string>(INITIAL_FAQS[0]?.id || '');
  const [supportOpen, setSupportOpen] = useState(false);
  const [subject, setSubject] = useState('');
  const [message, setMessage] = useState('');

  const filteredFaqs = useMemo(() => {
    const q = query.trim().toLowerCase();
    if (!q) return INITIAL_FAQS;
    return INITIAL_FAQS.filter(
      (f) => f.question.toLowerCase().includes(q) || f.answer.toLowerCase().includes(q)
    );
  }, [query]);

  const handleSupportSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!subject.trim() || !message.trim()) {
      showToast('Isi subjek dan detail pertanyaan terlebih dahulu.', 'error');
      return;
    }
    const mailto = `mailto:support@tripstay.me?subject=${encodeURIComponent(
      `[Bantuan TripStay] ${subject.trim()}`
    )}&body=${encodeURIComponent(message.trim())}`;
    window.location.href = mailto;
    setSupportOpen(false);
    setSubject('');
    setMessage('');
    showToast('Membuka aplikasi email ke tim dukungan TripStay.');
  };

  return (
    <div className="bg-[#FAF9F6] min-h-screen pb-24 md:pb-16 py-8">
      <div className="max-w-3xl mx-auto px-4 sm:px-6 space-y-6">
        <div>
          <p className="text-[11px] font-bold uppercase tracking-widest text-[#C22D15]">
            PUSAT DUKUNGAN 24/7
          </p>
          <h1 className="font-display text-3xl sm:text-4xl font-bold text-[#171717] mt-1">
            Bantuan &amp; FAQ
          </h1>
        </div>

        <div className="flex items-center gap-3 px-4 py-3.5 rounded-2xl border border-[#DDDDDD] bg-white focus-within:border-[#171717]">
          <Search className="w-4 h-4 text-[#D9381E]" aria-hidden="true" />
          <input
            type="text"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder="Cari pertanyaan..."
            aria-label="Cari pertanyaan bantuan"
            className="w-full bg-transparent text-sm text-[#171717] placeholder:text-[#737373]"
          />
        </div>

        <div className="space-y-3">
          <h2 className="font-display text-xl font-bold text-[#171717]">
            Pertanyaan yang sering diajukan
          </h2>
          {filteredFaqs.map((faq) => {
            const isOpen = openId === faq.id;
            return (
              <div
                key={faq.id}
                className="bg-white border border-[#DDDDDD] rounded-2xl overflow-hidden transition-all"
              >
                <button
                  type="button"
                  aria-expanded={isOpen}
                  onClick={() => setOpenId(isOpen ? '' : faq.id)}
                  className="w-full flex items-center justify-between gap-4 p-5 text-left"
                >
                  <span className="font-display text-base sm:text-lg font-bold text-[#171717]">
                    {faq.question}
                  </span>
                  <ChevronDown
                    aria-hidden="true"
                    className={`w-4 h-4 text-[#525252] shrink-0 transition-transform duration-200 ${
                      isOpen ? 'rotate-180 text-[#D9381E]' : ''
                    }`}
                  />
                </button>
                {isOpen && (
                  <div className="px-5 pb-5 text-sm text-[#525252] leading-relaxed border-t border-[#DDDDDD]/60 pt-3">
                    {faq.answer}
                  </div>
                )}
              </div>
            );
          })}
        </div>

        <button
          type="button"
          onClick={() => setSupportOpen(true)}
          className="w-full py-4 rounded-2xl bg-[#171717] hover:bg-[#2c2c2c] text-white font-semibold text-sm inline-flex items-center justify-center gap-2 transition-colors shadow-sm"
        >
          <Headphones className="w-4 h-4 text-[#F5D45F]" aria-hidden="true" />
          Hubungi Customer Support
        </button>
      </div>

      <Modal open={supportOpen} onClose={() => setSupportOpen(false)} title="Hubungi Customer Support">
        <form onSubmit={handleSupportSubmit} className="space-y-4">
          <div>
            <label htmlFor="faq-subject" className="block text-xs font-semibold mb-1">
              Subjek Bantuan
            </label>
            <input
              id="faq-subject"
              type="text"
              value={subject}
              onChange={(e) => setSubject(e.target.value)}
              placeholder="Contoh: Perubahan tanggal check-in"
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#DDDDDD] text-sm"
            />
          </div>
          <div>
            <label htmlFor="faq-message" className="block text-xs font-semibold mb-1">
              Detail Pertanyaan
            </label>
            <textarea
              id="faq-message"
              rows={4}
              value={message}
              onChange={(e) => setMessage(e.target.value)}
              placeholder="Jelaskan kendala atau pertanyaan kamu..."
              className="w-full px-3.5 py-2.5 rounded-xl border border-[#DDDDDD] text-sm"
            />
          </div>
          <button
            type="submit"
            className="w-full py-3.5 rounded-xl bg-[#D9381E] hover:bg-[#B82D16] text-white text-sm font-semibold transition-colors"
          >
            Kirim via Email Support
          </button>
        </form>
      </Modal>
    </div>
  );
};
