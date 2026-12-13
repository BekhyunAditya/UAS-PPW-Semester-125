import React, { useEffect, useMemo, useState } from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { formatShortDate, getDefaultDateOffset } from '../utils/format';

interface AvailabilityCalendarProps {
  bookedDates: string[];
  checkIn: string;
  checkOut: string;
  singleDayMode?: boolean;
  onSelectRange: (checkIn: string, checkOut: string) => void;
}

const WEEKDAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

function toDateStr(year: number, month: number, day: number): string {
  return `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
}

export const AvailabilityCalendar: React.FC<AvailabilityCalendarProps> = ({
  bookedDates,
  checkIn,
  checkOut,
  singleDayMode = false,
  onSelectRange,
}) => {
  const todayStr = getDefaultDateOffset(0);
  const initialDate = useMemo(() => {
    if (checkIn) {
      const d = new Date(checkIn + 'T00:00:00');
      if (!Number.isNaN(d.getTime())) return d;
    }
    return new Date();
  }, [checkIn]);

  const [viewYear, setViewYear] = useState(initialDate.getFullYear());
  const [viewMonth, setViewMonth] = useState(initialDate.getMonth());

  useEffect(() => {
    if (!checkIn) return;
    const d = new Date(checkIn + 'T00:00:00');
    if (!Number.isNaN(d.getTime())) {
      setViewYear(d.getFullYear());
      setViewMonth(d.getMonth());
    }
  }, [checkIn]);

  const monthLabel = new Date(viewYear, viewMonth, 1).toLocaleDateString('id-ID', {
    month: 'long',
    year: 'numeric',
  });

  const firstDayWeekday = new Date(viewYear, viewMonth, 1).getDay();
  const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

  const handlePrevMonth = () => {
    if (viewMonth === 0) {
      setViewMonth(11);
      setViewYear((y) => y - 1);
    } else {
      setViewMonth((m) => m - 1);
    }
  };

  const handleNextMonth = () => {
    if (viewMonth === 11) {
      setViewMonth(0);
      setViewYear((y) => y + 1);
    } else {
      setViewMonth((m) => m + 1);
    }
  };

  const hasBookedBetween = (start: string, end: string) => {
    return bookedDates.some((b) => b >= start && b <= end);
  };

  const handleDayClick = (dateStr: string) => {
    if (dateStr < todayStr || bookedDates.includes(dateStr)) return;

    if (singleDayMode) {
      onSelectRange(dateStr, dateStr);
      return;
    }

    if (!checkIn || (checkIn && checkOut && checkIn !== checkOut)) {
      const nextDay = new Date(dateStr + 'T00:00:00');
      nextDay.setDate(nextDay.getDate() + 1);
      const nextOut = toDateStr(nextDay.getFullYear(), nextDay.getMonth(), nextDay.getDate());
      onSelectRange(dateStr, bookedDates.includes(nextOut) ? dateStr : nextOut);
      return;
    }

    if (dateStr <= checkIn) {
      onSelectRange(dateStr, dateStr);
      return;
    }

    if (hasBookedBetween(checkIn, dateStr)) {
      onSelectRange(dateStr, dateStr);
      return;
    }

    onSelectRange(checkIn, dateStr);
  };

  const cells: Array<{ day: number; dateStr: string } | null> = [];
  for (let i = 0; i < firstDayWeekday; i++) {
    cells.push(null);
  }
  for (let d = 1; d <= daysInMonth; d++) {
    cells.push({ day: d, dateStr: toDateStr(viewYear, viewMonth, d) });
  }

  return (
    <div className="bg-white border border-[#E5E4DE] rounded-2xl p-3 sm:p-5 space-y-5">
      <div className="flex items-center justify-between">
        <button
          type="button"
          onClick={handlePrevMonth}
          className="w-11 h-11 rounded-lg border border-[#949490] flex items-center justify-center text-[#161616] hover:bg-[#F4F2EC] transition-colors"
          aria-label="Bulan sebelumnya"
        >
          <ChevronLeft className="w-4 h-4" aria-hidden="true" />
        </button>
        <h4 className="font-display text-lg font-bold capitalize text-[#161616]">
          {monthLabel}
        </h4>
        <button
          type="button"
          onClick={handleNextMonth}
          className="w-11 h-11 rounded-lg border border-[#949490] flex items-center justify-center text-[#161616] hover:bg-[#F4F2EC] transition-colors"
          aria-label="Bulan berikutnya"
        >
          <ChevronRight className="w-4 h-4" aria-hidden="true" />
        </button>
      </div>

      <div className="grid grid-cols-7 gap-1 text-center">
        {WEEKDAYS.map((w) => (
          <div key={w} className="text-[11px] font-semibold uppercase tracking-wider text-[#525252] py-1">
            {w}
          </div>
        ))}
        {cells.map((cell, idx) => {
          if (!cell) {
            return <div key={`empty-${idx}`} />;
          }
          const isPast = cell.dateStr < todayStr;
          const isBooked = bookedDates.includes(cell.dateStr);
          const isStart = cell.dateStr === checkIn;
          const isEnd = cell.dateStr === checkOut;
          const isInRange = checkIn && checkOut && cell.dateStr > checkIn && cell.dateStr < checkOut;
          const isSelected = isStart || isEnd;
          const statusText = isBooked
            ? 'Penuh'
            : isPast
            ? 'Sudah lewat'
            : isSelected
            ? 'Dipilih'
            : 'Tersedia';

          return (
            <button
              key={cell.dateStr}
              type="button"
              disabled={isPast || isBooked}
              aria-pressed={isSelected}
              aria-label={`${formatShortDate(cell.dateStr)} (${statusText})`}
              onClick={() => handleDayClick(cell.dateStr)}
              className={`min-h-[44px] rounded-lg text-sm font-medium transition-all duration-150 ${
                isBooked
                  ? 'bg-[#FDF0EC] text-[#9E2A2B] line-through cursor-not-allowed'
                  : isPast
                  ? 'bg-[#F5F2EC]/60 text-[#737373] cursor-not-allowed'
                  : isSelected
                  ? 'bg-[#171717] text-white font-bold shadow-sm'
                  : isInRange
                  ? 'bg-[#F5F2EC] text-[#171717] font-semibold'
                  : 'text-[#171717] hover:bg-[#F5F2EC] active:scale-95'
              }`}
            >
              {cell.day}
            </button>
          );
        })}
      </div>

      <div className="flex flex-wrap items-center gap-2.5 pt-2 border-t border-[#E5E4DE]">
        <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#F5F2EC] text-xs font-semibold text-[#171717]">
          <span className="w-2 h-2 rounded-full bg-white border border-[#171717]/30" />
          Tersedia
        </span>
        <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#171717] text-xs font-semibold text-white">
          <span className="w-2 h-2 rounded-full bg-[#F5D45F]" />
          Dipilih
        </span>
        <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FDF0EC] text-xs font-semibold text-[#C22D15]">
          <span className="w-2 h-2 rounded-full bg-[#C22D15]" />
          Penuh
        </span>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
        <div className="px-3.5 py-2.5 rounded-xl border border-[#E5E4DE] bg-[#FAF9F6]">
          <p className="text-[10px] font-semibold uppercase tracking-wider text-[#525252]">
            {singleDayMode ? 'Tanggal Kunjungan' : 'Check-in'}
          </p>
          <p className="text-sm font-semibold text-[#161616] mt-0.5">
            {checkIn ? formatShortDate(checkIn) : 'Pilih tanggal'}
          </p>
        </div>
        {!singleDayMode && (
          <div className="px-3.5 py-2.5 rounded-xl border border-[#E5E4DE] bg-[#FAF9F6]">
            <p className="text-[10px] font-semibold uppercase tracking-wider text-[#525252]">
              Check-out
            </p>
            <p className="text-sm font-semibold text-[#161616] mt-0.5">
              {checkOut && checkOut !== checkIn ? formatShortDate(checkOut) : 'Pilih tanggal akhir'}
            </p>
          </div>
        )}
      </div>
    </div>
  );
};
