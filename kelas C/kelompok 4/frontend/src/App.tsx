import React, { useLayoutEffect } from 'react';
import { BrowserRouter, Link, Route, Routes, useLocation } from 'react-router-dom';
import { AppProvider, useApp } from './context/AppContext';
import { Navbar } from './components/Navbar';
import { Footer } from './components/Footer';
import { ToastContainer } from './components/ToastContainer';
import { ErrorBoundary } from './components/ErrorBoundary';

import { HomePage } from './pages/HomePage';
import { SplashPage } from './pages/SplashPage';
import { LoginPage } from './pages/LoginPage';
import { RegisterPage } from './pages/RegisterPage';
import { SearchPage } from './pages/SearchPage';
import { VillaDetailPage } from './pages/VillaDetailPage';
import { WisataDetailPage } from './pages/WisataDetailPage';
import { ReservationPage } from './pages/ReservationPage';
import { CheckoutPage } from './pages/CheckoutPage';
import { PaymentSuccessPage } from './pages/PaymentSuccessPage';
import { OrdersPage } from './pages/OrdersPage';
import { ProfilePage } from './pages/ProfilePage';
import { PromosPage, PromoDetailPage } from './pages/PromosPage';
import { VouchersPage } from './pages/VouchersPage';
import { FavoritesPage } from './pages/FavoritesPage';
import { WriteReviewPage } from './pages/WriteReviewPage';
import { NotificationsPage } from './pages/NotificationsPage';
import { HelpFAQPage } from './pages/HelpFAQPage';

import { AdminDashboardPage } from './pages/admin/AdminDashboardPage';
import { AdminVillasPage } from './pages/admin/AdminVillasPage';
import { AdminWisataPage } from './pages/admin/AdminWisataPage';
import { AdminReservationsPage } from './pages/admin/AdminReservationsPage';
import { AdminPromosPage } from './pages/admin/AdminPromosPage';
import { AdminUsersPage } from './pages/admin/AdminUsersPage';
import { AdminReportsPage } from './pages/admin/AdminReportsPage';
import { AdminIntegrationsPage } from './pages/admin/AdminIntegrationsPage';

import { PartnerDashboardPage } from './pages/partner/PartnerDashboardPage';
import { PartnerPropertiesPage } from './pages/partner/PartnerPropertiesPage';
import { PartnerWisataPage } from './pages/partner/PartnerWisataPage';
import { PartnerVouchersPage } from './pages/partner/PartnerVouchersPage';
import { PartnerEarningsPage } from './pages/partner/PartnerEarningsPage';

const ScrollToTop: React.FC = () => {
  const { pathname } = useLocation();
  useLayoutEffect(() => {
    window.scrollTo({ top: 0, behavior: 'instant' as ScrollBehavior });
  }, [pathname]);
  return null;
};

const AdminRoute: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const { currentUser, isLoading } = useApp();

  if (isLoading && !currentUser) {
    return (
      <div className="min-h-dvh bg-[#F5F2EC] flex items-center justify-center px-4">
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center space-y-2 max-w-sm w-full">
          <p className="text-sm font-semibold text-[#171717]">Memeriksa akses admin...</p>
          <p className="text-xs text-[#525252]">Menghubungkan sesi ke server TripStay.</p>
        </div>
      </div>
    );
  }

  if (!currentUser || (currentUser.role !== 'admin' && currentUser.role !== 'staff')) {
    return (
      <div className="min-h-dvh bg-[#F5F2EC] flex items-center justify-center px-4">
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-6 sm:p-8 text-center space-y-4 max-w-md w-full">
          <h1 className="font-display text-2xl font-bold text-[#171717]">
            Halaman Khusus Admin Operasional
          </h1>
          <p className="text-sm text-[#525252]">
            Masuk menggunakan akun Admin untuk mengelola properti villa, destinasi wisata, reservasi, dan laporan.
          </p>
          <div className="flex flex-col sm:flex-row gap-2.5 justify-center pt-2">
            <Link
              to="/login"
              className="px-5 py-2.5 rounded-xl bg-[#171717] text-white text-sm font-semibold hover:bg-[#2c2c2c]"
            >
              Masuk sebagai Admin
            </Link>
            <Link
              to="/"
              className="px-5 py-2.5 rounded-xl border border-[#DDDDDD] text-sm font-semibold text-[#171717] hover:bg-[#F5F2EC]"
            >
              Kembali ke Beranda
            </Link>
          </div>
        </div>
      </div>
    );
  }

  return <>{children}</>;
};

const PartnerRoute: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const { currentUser, isLoading } = useApp();

  if (isLoading && !currentUser) {
    return (
      <div className="min-h-dvh bg-[#F5F2EC] flex items-center justify-center px-4">
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-8 text-center space-y-2 max-w-sm w-full">
          <p className="text-sm font-semibold text-[#171717]">Memeriksa akses mitra...</p>
          <p className="text-xs text-[#525252]">Menghubungkan sesi ke server TripStay.</p>
        </div>
      </div>
    );
  }

  if (!currentUser || currentUser.role !== 'partner') {
    return (
      <div className="min-h-dvh bg-[#F5F2EC] flex items-center justify-center px-4">
        <div className="bg-white border border-[#DDDDDD] rounded-2xl p-6 sm:p-8 text-center space-y-4 max-w-md w-full">
          <h1 className="font-display text-2xl font-bold text-[#171717]">
            Halaman Khusus Mitra Properti
          </h1>
          <p className="text-sm text-[#525252]">
            Masuk menggunakan akun Mitra untuk mengelola properti villa/hotel, wisata, voucher, dan komisi.
          </p>
          <div className="flex flex-col sm:flex-row gap-2.5 justify-center pt-2">
            <Link
              to="/login"
              className="px-5 py-2.5 rounded-xl bg-[#171717] text-white text-sm font-semibold hover:bg-[#2c2c2c]"
            >
              Masuk sebagai Mitra
            </Link>
            <Link
              to="/register"
              className="px-5 py-2.5 rounded-xl border border-[#DDDDDD] text-sm font-semibold text-[#171717] hover:bg-[#F5F2EC]"
            >
              Daftar Mitra
            </Link>
          </div>
        </div>
      </div>
    );
  }

  return <>{children}</>;
};

const AppShell: React.FC = () => {
  const location = useLocation();
  const isSplash = location.pathname === '/splash';
  const isAdmin = location.pathname.startsWith('/admin');
  const isPartner = location.pathname.startsWith('/partner');
  const hideChrome = isSplash || isAdmin || isPartner;

  return (
    <div className="min-h-dvh flex flex-col bg-white text-[#171717]">
      <a
        href="#main-content"
        className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:px-4 focus:py-2 focus:bg-[#171717] focus:text-white focus:rounded-lg focus:text-sm focus:font-semibold"
      >
        Lewati ke konten utama
      </a>
      <ScrollToTop />
      {!hideChrome && <Navbar />}
      <main id="main-content" className="flex-1">
        <Routes>
          <Route path="/" element={<HomePage />} />
          <Route path="/splash" element={<SplashPage />} />
          <Route path="/login" element={<LoginPage />} />
          <Route path="/register" element={<RegisterPage />} />
          <Route path="/search" element={<SearchPage />} />
          <Route path="/villa/:id" element={<VillaDetailPage />} />
          <Route path="/wisata/:id" element={<WisataDetailPage />} />
          <Route path="/reserve/:type/:id" element={<ReservationPage />} />
          <Route path="/checkout" element={<CheckoutPage />} />
          <Route path="/payment-success" element={<PaymentSuccessPage />} />
          <Route path="/payment-success/:bookingId" element={<PaymentSuccessPage />} />
          <Route path="/orders" element={<OrdersPage />} />
          <Route path="/profile" element={<ProfilePage />} />
          <Route path="/promos" element={<PromosPage />} />
          <Route path="/promos/:id" element={<PromoDetailPage />} />
          <Route path="/vouchers" element={<VouchersPage />} />
          <Route path="/favorites" element={<FavoritesPage />} />
          <Route path="/review/:type/:id" element={<WriteReviewPage />} />
          <Route path="/notifications" element={<NotificationsPage />} />
          <Route path="/help" element={<HelpFAQPage />} />

          <Route
            path="/admin"
            element={
              <AdminRoute>
                <AdminDashboardPage />
              </AdminRoute>
            }
          />
          <Route
            path="/admin/villas"
            element={
              <AdminRoute>
                <AdminVillasPage />
              </AdminRoute>
            }
          />
          <Route
            path="/admin/wisata"
            element={
              <AdminRoute>
                <AdminWisataPage />
              </AdminRoute>
            }
          />
          <Route
            path="/admin/reservations"
            element={
              <AdminRoute>
                <AdminReservationsPage />
              </AdminRoute>
            }
          />
          <Route
            path="/admin/promos"
            element={
              <AdminRoute>
                <AdminPromosPage />
              </AdminRoute>
            }
          />
          <Route
            path="/admin/users"
            element={
              <AdminRoute>
                <AdminUsersPage />
              </AdminRoute>
            }
          />
          <Route
            path="/admin/reports"
            element={
              <AdminRoute>
                <AdminReportsPage />
              </AdminRoute>
            }
          />
          <Route
            path="/admin/integrations"
            element={
              <AdminRoute>
                <AdminIntegrationsPage />
              </AdminRoute>
            }
          />

          <Route
            path="/partner"
            element={
              <PartnerRoute>
                <PartnerDashboardPage />
              </PartnerRoute>
            }
          />
          <Route
            path="/partner/properties"
            element={
              <PartnerRoute>
                <PartnerPropertiesPage />
              </PartnerRoute>
            }
          />
          <Route
            path="/partner/wisata"
            element={
              <PartnerRoute>
                <PartnerWisataPage />
              </PartnerRoute>
            }
          />
          <Route
            path="/partner/vouchers"
            element={
              <PartnerRoute>
                <PartnerVouchersPage />
              </PartnerRoute>
            }
          />
          <Route
            path="/partner/earnings"
            element={
              <PartnerRoute>
                <PartnerEarningsPage />
              </PartnerRoute>
            }
          />

          <Route
            path="*"
            element={
              <div className="min-h-[70dvh] bg-[#FAF9F6] flex items-center justify-center px-4 pb-24 md:pb-12">
                <div className="bg-white border border-[#DDDDDD] rounded-3xl p-8 max-w-md w-full text-center space-y-4">
                  <p className="text-xs font-bold uppercase tracking-widest text-[#C22D15]">404</p>
                  <h1 className="font-display text-3xl font-bold text-[#171717]">Halaman Tidak Ditemukan</h1>
                  <p className="text-sm text-[#525252]">
                    Tautan yang kamu tuju sudah berpindah atau tidak tersedia.
                  </p>
                  <Link
                    to="/"
                    className="inline-block px-6 py-3 rounded-xl bg-[#171717] text-white text-sm font-semibold hover:bg-[#2c2c2c]"
                  >
                    Kembali ke Beranda
                  </Link>
                </div>
              </div>
            }
          />
        </Routes>
      </main>
      {!hideChrome && <Footer />}
      <ToastContainer />
    </div>
  );
};

export function App() {
  return (
    <AppProvider>
      <BrowserRouter>
        <ErrorBoundary>
          <AppShell />
        </ErrorBoundary>
      </BrowserRouter>
    </AppProvider>
  );
}

export default App;
