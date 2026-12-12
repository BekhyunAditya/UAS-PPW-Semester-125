import React from 'react';
import { Link } from 'react-router-dom';

interface ErrorBoundaryState {
  hasError: boolean;
}

export class ErrorBoundary extends React.Component<{ children: React.ReactNode }, ErrorBoundaryState> {
  state: ErrorBoundaryState = { hasError: false };

  static getDerivedStateFromError(): ErrorBoundaryState {
    return { hasError: true };
  }

  render() {
    if (this.state.hasError) {
      return (
        <div className="min-h-screen bg-[#FAF9F6] flex items-center justify-center px-4">
          <div className="bg-white border border-[#DDDDDD] rounded-3xl p-8 max-w-md w-full text-center space-y-4 shadow-sm">
            <p className="text-xs font-bold uppercase tracking-widest text-[#C22D15]">TERJADI KESALAHAN</p>
            <h1 className="font-display text-2xl font-bold text-[#171717]">
              Halaman gagal dimuat
            </h1>
            <p className="text-sm text-[#525252]">
              Coba muat ulang halaman atau kembali ke beranda TripStay.
            </p>
            <div className="flex flex-col sm:flex-row gap-2.5 justify-center pt-2">
              <button
                type="button"
                onClick={() => window.location.reload()}
                className="px-5 py-2.5 rounded-xl bg-[#171717] text-white text-sm font-semibold hover:bg-[#2c2c2c]"
              >
                Muat Ulang
              </button>
              <Link
                to="/"
                onClick={() => this.setState({ hasError: false })}
                className="px-5 py-2.5 rounded-xl border border-[#DDDDDD] bg-white text-sm font-semibold text-[#171717]"
              >
                Kembali ke Beranda
              </Link>
            </div>
          </div>
        </div>
      );
    }

    return this.props.children;
  }
}
