import React, { createContext, useContext, useEffect, useState, useCallback } from 'react';
import {
  AdminDashboardData,
  AdminReportsData,
  AppUser,
  BookingStatus,
  ItemType,
  NotificationItem,
  PartnerItem,
  PaymentMethod,
  Promo,
  Reservation,
  Review,
  ToastMessage,
  Villa,
  Wisata,
} from '../types';
import {
  api,
  ApiError,
  getAuthToken,
  mapFrontendStatusToBackend,
  setAuthToken,
} from '../services/api';
import { getDefaultDateOffset } from '../utils/format';

export interface BookingDraft {
  itemType: ItemType;
  itemId: string;
  checkIn: string;
  checkOut: string;
  guests: number;
  notes: string;
}

export interface SnapCheckoutResult {
  reservation: Reservation;
  snapToken?: string;
  redirectUrl?: string;
  alreadyPaid?: boolean;
  snapFailed?: boolean;
}

interface LocalPrefs {
  favorites: string[];
  claimedVouchers: string[];
  selectedPromoCode: string;
  bookingDraft: BookingDraft | null;
  notifications: NotificationItem[];
  notifEnabled: boolean;
}

const PREFS_KEY = 'tripstay_user_prefs_v2';

const DEFAULT_PREFS: LocalPrefs = {
  favorites: [],
  claimedVouchers: [],
  selectedPromoCode: '',
  bookingDraft: null,
  notifications: [],
  notifEnabled: true,
};

function loadPrefs(): LocalPrefs {
  try {
    const raw = localStorage.getItem(PREFS_KEY);
    if (!raw) return DEFAULT_PREFS;
    return { ...DEFAULT_PREFS, ...JSON.parse(raw) };
  } catch {
    return DEFAULT_PREFS;
  }
}

interface AppContextValue {
  villas: Villa[];
  wisataList: Wisata[];
  promos: Promo[];
  adminVillas: Villa[];
  adminWisata: Wisata[];
  adminPromos: Promo[];
  reservations: Reservation[];
  users: AppUser[];
  partners: PartnerItem[];
  adminDashboard: AdminDashboardData | null;
  adminReports: AdminReportsData | null;
  notifications: NotificationItem[];
  notifEnabled: boolean;
  reviews: Review[];
  currentUser: AppUser | null;
  favorites: string[];
  claimedVouchers: string[];
  selectedPromoCode: string;
  bookingDraft: BookingDraft | null;
  toasts: ToastMessage[];
  unreadNotificationsCount: number;
  isLoading: boolean;
  error: string | null;
  refreshData: () => Promise<void>;
  showToast: (message: string, type?: ToastMessage['type']) => void;
  dismissToast: (id: string) => void;

  login: (email: string, password: string, remember?: boolean) => Promise<AppUser | null>;
  loginAsDemo: (role: 'user' | 'admin') => Promise<AppUser | null>;
  register: (name: string, email: string, password: string, phone?: string) => Promise<boolean>;
  logout: () => Promise<void>;
  updateProfile: (name: string, email: string, phone: string) => Promise<boolean>;

  isFavorite: (type: ItemType, id: string) => boolean;
  toggleFavorite: (type: ItemType, id: string, label?: string) => void;
  claimVoucher: (code: string) => void;
  setSelectedPromoCode: (code: string) => void;
  setNotifEnabled: (enabled: boolean) => void;

  setBookingDraft: (draft: BookingDraft | null) => void;
  confirmReservationAndPay: (
    paymentMethod: PaymentMethod,
    promoCode?: string
  ) => Promise<SnapCheckoutResult | null>;
  resumePayment: (
    reservationId: number,
    paymentMethod: PaymentMethod
  ) => Promise<SnapCheckoutResult | null>;
  cancelReservation: (reservationId: string) => Promise<void>;
  addReview: (
    itemType: ItemType,
    itemId: string,
    rating: number,
    comment: string,
    reservationId?: string
  ) => Promise<boolean>;

  markNotificationRead: (id: string) => void;
  markAllNotificationsRead: () => void;

  addVilla: (villa: Omit<Villa, 'id' | 'rating' | 'reviewCount' | 'bookedDates'>) => Promise<boolean>;
  updateVilla: (villa: Villa) => Promise<boolean>;
  deleteVilla: (id: string) => Promise<void>;
  verifyVilla: (id: string, status: 'active' | 'rejected') => Promise<void>;

  addWisata: (wisata: Omit<Wisata, 'id' | 'rating' | 'reviewCount'>) => Promise<boolean>;
  updateWisata: (wisata: Wisata) => Promise<boolean>;
  deleteWisata: (id: string) => Promise<void>;

  updateReservationStatus: (id: string, status: BookingStatus) => Promise<void>;

  addPromo: (promo: Omit<Promo, 'id'>) => Promise<boolean>;
  updatePromo: (promo: Promo) => Promise<boolean>;
  togglePromoStatus: (id: string) => Promise<void>;
  deletePromo: (id: string) => Promise<void>;

  toggleUserStatus: (id: string) => Promise<void>;
  verifyPartner: (partnerId: number, status: 'verified' | 'rejected') => Promise<void>;
}

const AppContext = createContext<AppContextValue | undefined>(undefined);

export const AppProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [villas, setVillas] = useState<Villa[]>([]);
  const [wisataList, setWisataList] = useState<Wisata[]>([]);
  const [promos, setPromos] = useState<Promo[]>([]);
  const [adminVillas, setAdminVillas] = useState<Villa[]>([]);
  const [adminWisata, setAdminWisata] = useState<Wisata[]>([]);
  const [adminPromos, setAdminPromos] = useState<Promo[]>([]);
  const [reviews, setReviews] = useState<Review[]>([]);
  const [reservations, setReservations] = useState<Reservation[]>([]);
  const [users, setUsers] = useState<AppUser[]>([]);
  const [partners, setPartners] = useState<PartnerItem[]>([]);
  const [adminDashboard, setAdminDashboard] = useState<AdminDashboardData | null>(null);
  const [adminReports, setAdminReports] = useState<AdminReportsData | null>(null);
  const [currentUser, setCurrentUser] = useState<AppUser | null>(null);
  const [prefs, setPrefs] = useState<LocalPrefs>(loadPrefs);
  const [toasts, setToasts] = useState<ToastMessage[]>([]);
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    try {
      localStorage.setItem(PREFS_KEY, JSON.stringify(prefs));
    } catch {
      // Ignore storage quota errors.
    }
  }, [prefs]);

  const dismissToast = useCallback((id: string) => {
    setToasts((prev) => prev.filter((t) => t.id !== id));
  }, []);

  const showToast = useCallback((message: string, type: ToastMessage['type'] = 'success') => {
    const id = `toast-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`;
    setToasts((prev) => [...prev, { id, type, message }]);
    setTimeout(() => {
      setToasts((prev) => prev.filter((t) => t.id !== id));
    }, 3600);
  }, []);

  const loadAuthenticatedData = useCallback(async (user: AppUser) => {
    const bookingsData = await api.fetchBookings();
    setReservations(bookingsData);

    if (user.role === 'admin') {
      const [dash, rep, allHotels, allWisata, allVouchers, usersData, partnersData] =
        await Promise.all([
          api.fetchAdminDashboard(),
          api.fetchAdminReports(),
          api.fetchAdminHotels(),
          api.fetchAdminWisata(),
          api.fetchVouchers(true),
          api.fetchAdminUsers(),
          api.fetchAdminPartners(),
        ]);
      setAdminDashboard(dash);
      setAdminReports(rep);
      setAdminVillas(allHotels);
      setAdminWisata(allWisata);
      setAdminPromos(allVouchers);
      setUsers(usersData);
      setPartners(partnersData);
    } else {
      setAdminVillas([]);
      setAdminWisata([]);
      setAdminPromos([]);
    }
  }, []);

  const refreshData = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [villasData, wisataData, promosData] = await Promise.all([
        api.fetchVillas(),
        api.fetchWisata(),
        api.fetchVouchers(false),
      ]);
      setVillas(villasData);
      setWisataList(wisataData);
      setPromos(promosData);

      try {
        const reviewsData = await api.fetchReviews(villasData, wisataData);
        setReviews(reviewsData);
      } catch {
        setReviews([]);
      }

      if (getAuthToken()) {
        try {
          const me = await api.me();
          setCurrentUser(me);
          await loadAuthenticatedData(me);
        } catch {
          setAuthToken(null);
          setCurrentUser(null);
          setReservations([]);
        }
      }
    } catch (err) {
      const msg = err instanceof Error ? err.message : 'Gagal memuat data dari server.';
      setError(msg);
    } finally {
      setIsLoading(false);
    }
  }, [loadAuthenticatedData]);

  useEffect(() => {
    refreshData();
  }, [refreshData]);

  const login = useCallback(
    async (email: string, password: string, remember = true): Promise<AppUser | null> => {
      try {
        const user = await api.login(email, password, remember);
        setCurrentUser(user);
        await loadAuthenticatedData(user);
        showToast(`Selamat datang kembali, ${user.name}!`);
        return user;
      } catch (err) {
        const msg = err instanceof ApiError ? err.message : 'Email atau password salah.';
        showToast(msg, 'error');
        return null;
      }
    },
    [loadAuthenticatedData, showToast]
  );

  const loginAsDemo = useCallback(
    async (role: 'user' | 'admin'): Promise<AppUser | null> => {
      const email = role === 'admin' ? 'admin@tripstay.test' : 'naufal@tripstay.test';
      return login(email, 'password123', true);
    },
    [login]
  );

  const register = useCallback(
    async (name: string, email: string, password: string, phone = ''): Promise<boolean> => {
      try {
        const user = await api.register(name, email, password, phone);
        setCurrentUser(user);
        await loadAuthenticatedData(user);
        showToast(`Akun ${user.name} berhasil dibuat!`);
        return true;
      } catch (err) {
        const msg = err instanceof ApiError ? err.message : 'Registrasi gagal. Periksa input kamu.';
        showToast(msg, 'error');
        return false;
      }
    },
    [loadAuthenticatedData, showToast]
  );

  const logout = useCallback(async () => {
    await api.logout();
    setCurrentUser(null);
    setReservations([]);
    setUsers([]);
    setPartners([]);
    setAdminVillas([]);
    setAdminWisata([]);
    setAdminPromos([]);
    setAdminDashboard(null);
    setAdminReports(null);
    setPrefs(DEFAULT_PREFS);
    try {
      localStorage.removeItem(PREFS_KEY);
    } catch {
      // Ignore storage errors.
    }
    showToast('Kamu telah keluar dari akun.', 'info');
    await refreshData();
  }, [refreshData, showToast]);

  const updateProfile = useCallback(
    async (name: string, email: string, phone: string): Promise<boolean> => {
      try {
        const updated = await api.updateProfile(name, email, phone);
        setCurrentUser(updated);
        showToast('Profil berhasil diperbarui.');
        return true;
      } catch (err) {
        const msg = err instanceof ApiError ? err.message : 'Gagal memperbarui profil.';
        showToast(msg, 'error');
        return false;
      }
    },
    [showToast]
  );

  const isFavorite = useCallback(
    (type: ItemType, id: string) => prefs.favorites.includes(`${type}:${id}`),
    [prefs.favorites]
  );

  const toggleFavorite = useCallback(
    (type: ItemType, id: string, label?: string) => {
      const key = `${type}:${id}`;
      const exists = prefs.favorites.includes(key);
      setPrefs((prev) => ({
        ...prev,
        favorites: exists ? prev.favorites.filter((f) => f !== key) : [...prev.favorites, key],
      }));
      showToast(
        exists
          ? `${label || 'Item'} dihapus dari favorit.`
          : `${label || 'Item'} disimpan ke favorit.`,
        exists ? 'info' : 'success'
      );
    },
    [prefs.favorites, showToast]
  );

  const claimVoucher = useCallback(
    (code: string) => {
      const normalized = code.toUpperCase();
      setPrefs((prev) => ({
        ...prev,
        claimedVouchers: Array.from(new Set([...prev.claimedVouchers, normalized])),
        selectedPromoCode: normalized,
      }));
      showToast(`Kode ${normalized} siap dipakai saat checkout!`);
    },
    [showToast]
  );

  const setSelectedPromoCode = useCallback((code: string) => {
    setPrefs((prev) => ({ ...prev, selectedPromoCode: code }));
  }, []);

  const setNotifEnabled = useCallback((enabled: boolean) => {
    setPrefs((prev) => ({ ...prev, notifEnabled: enabled }));
  }, []);

  const setBookingDraft = useCallback((draft: BookingDraft | null) => {
    setPrefs((prev) => ({ ...prev, bookingDraft: draft }));
  }, []);

  const resumePayment = useCallback(
    async (reservationId: number, paymentMethod: PaymentMethod): Promise<SnapCheckoutResult | null> => {
      try {
        const snap = await api.createSnapPayment(reservationId, paymentMethod);
        const target = reservations.find((r) => r.backendId === reservationId) || {
          id: String(reservationId),
          backendId: reservationId,
          bookingCode: '',
          userId: currentUser?.id || '',
          userName: currentUser?.name || 'Traveler',
          itemId: '',
          itemType: 'villa' as const,
          itemName: 'Reservasi TripStay',
          itemLocation: '',
          itemImage: '/images/villa-sunset.jpg',
          checkIn: '',
          checkOut: '',
          guests: 1,
          subtotal: 0,
          discount: 0,
          serviceFee: 0,
          total: 0,
          paymentMethod,
          status: 'Menunggu' as const,
          createdAt: 'Hari ini',
        };
        return {
          reservation: target,
          snapToken: snap.snap_token,
          redirectUrl: snap.redirect_url,
          alreadyPaid: Boolean(snap.already_paid),
        };
      } catch (err) {
        const msg = err instanceof ApiError ? err.message : 'Gagal membuat sesi pembayaran Midtrans.';
        showToast(msg, 'error');
        return null;
      }
    },
    [currentUser, reservations, showToast]
  );

  const confirmReservationAndPay = useCallback(
    async (paymentMethod: PaymentMethod, promoCode?: string): Promise<SnapCheckoutResult | null> => {
      if (!prefs.bookingDraft) return null;
      if (!currentUser) {
        showToast('Silakan masuk terlebih dahulu untuk melanjutkan pembayaran.', 'error');
        return null;
      }

      const draft = prefs.bookingDraft;
      let booking: Reservation;
      try {
        if (draft.itemType === 'villa') {
          const villa = villas.find((v) => v.id === draft.itemId);
          if (!villa || !villa.backendId) {
            showToast('Data villa tidak valid.', 'error');
            return null;
          }
          booking = await api.createBooking({
            item_type: 'villa',
            villa_id: villa.backendId,
            room_id: villa.defaultRoomId,
            check_in: draft.checkIn,
            check_out: draft.checkOut,
            guests: draft.guests,
            notes: draft.notes,
            voucher_code: promoCode || undefined,
          });
        } else {
          const wisata = wisataList.find((w) => w.id === draft.itemId);
          if (!wisata || !wisata.backendId) {
            showToast('Data wisata tidak valid.', 'error');
            return null;
          }
          booking = await api.createBooking({
            item_type: 'wisata',
            wisata_id: wisata.backendId,
            check_in: draft.checkIn,
            check_out: draft.checkIn,
            guests: draft.guests,
            notes: draft.notes,
            voucher_code: promoCode || undefined,
          });
        }
      } catch (err) {
        const msg = err instanceof ApiError ? err.message : 'Gagal memproses reservasi.';
        showToast(msg, 'error');
        return null;
      }

      // Booking succeeded: clear draft immediately so retries don't create duplicate orphan holds.
      setPrefs((prev) => ({
        ...prev,
        bookingDraft: null,
        selectedPromoCode: '',
        notifications: prev.notifEnabled
          ? [
              {
                id: `notif-${Date.now()}`,
                badge: 'BOOKING',
                title: `Reservasi ${booking.bookingCode} dibuat`,
                message: `Lanjutkan pembayaran untuk ${booking.itemName}.`,
                timeAgo: 'Baru saja',
                read: false,
              },
              ...prev.notifications,
            ]
          : prev.notifications,
      }));

      try {
        const snap = await api.createSnapPayment(booking.backendId!, paymentMethod);
        await refreshData();
        return {
          reservation: booking,
          snapToken: snap.snap_token,
          redirectUrl: snap.redirect_url,
          alreadyPaid: Boolean(snap.already_paid),
        };
      } catch (err) {
        const msg =
          err instanceof ApiError
            ? `${err.message} Lanjutkan pembayaran dari menu Pesanan.`
            : 'Reservasi tersimpan, lanjutkan pembayaran dari menu Pesanan.';
        showToast(msg, 'info');
        await refreshData();
        return {
          reservation: booking,
          snapFailed: true,
        };
      }
    },
    [currentUser, prefs.bookingDraft, refreshData, showToast, villas, wisataList]
  );

  const cancelReservation = useCallback(
    async (reservationId: string) => {
      try {
        await api.cancelBooking(Number(reservationId));
        showToast('Reservasi berhasil dibatalkan.', 'info');
        await refreshData();
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal membatalkan reservasi.', 'error');
      }
    },
    [refreshData, showToast]
  );

  const addReview = useCallback(
    async (
      _itemType: ItemType,
      _itemId: string,
      rating: number,
      comment: string,
      reservationId?: string
    ): Promise<boolean> => {
      if (!reservationId) {
        showToast('Pilih pesanan yang sudah dibayar untuk memberi ulasan.', 'error');
        return false;
      }
      try {
        await api.createReview(Number(reservationId), rating, comment);
        showToast('Ulasan kamu berhasil dikirim!');
        await refreshData();
        return true;
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal mengirim ulasan.', 'error');
        return false;
      }
    },
    [refreshData, showToast]
  );

  const markNotificationRead = useCallback((id: string) => {
    setPrefs((prev) => ({
      ...prev,
      notifications: prev.notifications.map((n) => (n.id === id ? { ...n, read: true } : n)),
    }));
  }, []);

  const markAllNotificationsRead = useCallback(() => {
    setPrefs((prev) => ({
      ...prev,
      notifications: prev.notifications.map((n) => ({ ...n, read: true })),
    }));
    showToast('Semua notifikasi ditandai sudah dibaca.', 'info');
  }, [showToast]);

  const addVilla = useCallback(
    async (villa: Omit<Villa, 'id' | 'rating' | 'reviewCount' | 'bookedDates'>): Promise<boolean> => {
      try {
        await api.createAdminHotel({
          name: villa.name,
          city: villa.location,
          region: villa.region,
          address: villa.address || `${villa.location}, ${villa.region}`,
          description: villa.description,
          bedrooms: villa.bedrooms,
          max_guests: villa.maxGuests,
          featured: villa.featured ?? true,
          base_price: villa.pricePerNight,
          image_url: villa.image,
          facilities: villa.facilities,
        });
        showToast(`${villa.name} berhasil ditambahkan!`);
        await refreshData();
        return true;
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal menambahkan villa.', 'error');
        return false;
      }
    },
    [refreshData, showToast]
  );

  const updateVilla = useCallback(
    async (villa: Villa): Promise<boolean> => {
      if (!villa.backendId) return false;
      try {
        await api.updateAdminHotel(villa.backendId, {
          name: villa.name,
          city: villa.location,
          region: villa.region,
          description: villa.description,
          bedrooms: villa.bedrooms,
          max_guests: villa.maxGuests,
          base_price: villa.pricePerNight,
          image_url: villa.image,
          facilities: villa.facilities,
        });
        showToast(`Data ${villa.name} diperbarui.`);
        await refreshData();
        return true;
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal memperbarui villa.', 'error');
        return false;
      }
    },
    [refreshData, showToast]
  );

  const deleteVilla = useCallback(
    async (id: string) => {
      const target = adminVillas.find((v) => v.id === id) || villas.find((v) => v.id === id);
      if (!target?.backendId) return;
      try {
        await api.deleteAdminHotel(target.backendId);
        showToast('Villa berhasil dihapus atau dinonaktifkan.', 'info');
        await refreshData();
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal menghapus villa.', 'error');
      }
    },
    [adminVillas, refreshData, showToast, villas]
  );

  const verifyVilla = useCallback(
    async (id: string, status: 'active' | 'rejected') => {
      const target = adminVillas.find((v) => v.id === id) || villas.find((v) => v.id === id);
      if (!target?.backendId) return;
      try {
        await api.verifyHotel(target.backendId, status);
        showToast(`Status villa diubah ke ${status}.`);
        await refreshData();
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal memverifikasi villa.', 'error');
      }
    },
    [adminVillas, refreshData, showToast, villas]
  );

  const addWisata = useCallback(
    async (wisata: Omit<Wisata, 'id' | 'rating' | 'reviewCount'>): Promise<boolean> => {
      try {
        await api.createAdminWisata({
          name: wisata.name,
          location: wisata.location,
          region: wisata.region,
          ticket_price: wisata.ticketPrice,
          open_hours: wisata.openHours,
          image_url: wisata.image,
          description: wisata.description,
          facilities: wisata.facilities,
          featured: wisata.featured ?? true,
        });
        showToast(`Destinasi ${wisata.name} berhasil ditambahkan!`);
        await refreshData();
        return true;
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal menambah destinasi.', 'error');
        return false;
      }
    },
    [refreshData, showToast]
  );

  const updateWisata = useCallback(
    async (wisata: Wisata): Promise<boolean> => {
      if (!wisata.backendId) return false;
      try {
        await api.updateAdminWisata(wisata.backendId, {
          name: wisata.name,
          location: wisata.location,
          region: wisata.region,
          ticket_price: wisata.ticketPrice,
          open_hours: wisata.openHours,
          image_url: wisata.image,
          description: wisata.description,
          facilities: wisata.facilities,
        });
        showToast(`Data ${wisata.name} diperbarui.`);
        await refreshData();
        return true;
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal memperbarui wisata.', 'error');
        return false;
      }
    },
    [refreshData, showToast]
  );

  const deleteWisata = useCallback(
    async (id: string) => {
      const target = adminWisata.find((w) => w.id === id) || wisataList.find((w) => w.id === id);
      if (!target?.backendId) return;
      try {
        await api.deleteAdminWisata(target.backendId);
        showToast('Destinasi wisata dihapus atau dinonaktifkan.', 'info');
        await refreshData();
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal menghapus destinasi.', 'error');
      }
    },
    [adminWisata, refreshData, showToast, wisataList]
  );

  const updateReservationStatus = useCallback(
    async (id: string, status: BookingStatus) => {
      try {
        await api.updateBookingStatus(Number(id), mapFrontendStatusToBackend(status));
        showToast(`Status reservasi diperbarui ke ${status}.`);
        await refreshData();
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal memperbarui status.', 'error');
      }
    },
    [refreshData, showToast]
  );

  const addPromo = useCallback(
    async (promo: Omit<Promo, 'id'>): Promise<boolean> => {
      try {
        const start = promo.validFromRaw || getDefaultDateOffset(0);
        const end = promo.validUntilRaw || '2026-12-31';
        await api.createVoucher({
          code: promo.code,
          title: promo.title,
          subtitle: promo.subtitle,
          discount_type: promo.discountType,
          discount: promo.discountValue,
          max_discount: promo.maxDiscount ?? promo.discountValue,
          min_booking: promo.minTransaction,
          start_date: start,
          end_date: end,
          status: 'active',
        });
        showToast(`Promo ${promo.code} berhasil dibuat!`);
        await refreshData();
        return true;
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal membuat promo.', 'error');
        return false;
      }
    },
    [refreshData, showToast]
  );

  const updatePromo = useCallback(
    async (promo: Promo): Promise<boolean> => {
      if (!promo.backendId) return false;
      try {
        await api.updateVoucher(promo.backendId, {
          code: promo.code,
          title: promo.title,
          subtitle: promo.subtitle,
          discount_type: promo.discountType,
          discount: promo.discountValue,
          max_discount: promo.maxDiscount ?? null,
          min_booking: promo.minTransaction,
          end_date: promo.validUntilRaw || '2026-12-31',
        });
        showToast(`Promo ${promo.code} diperbarui.`);
        await refreshData();
        return true;
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal memperbarui promo.', 'error');
        return false;
      }
    },
    [refreshData, showToast]
  );

  const togglePromoStatus = useCallback(
    async (id: string) => {
      const target = adminPromos.find((p) => p.id === id) || promos.find((p) => p.id === id);
      if (!target?.backendId) return;
      const nextStatus = target.status === 'Aktif' ? 'inactive' : 'active';
      try {
        await api.updateVoucher(target.backendId, { status: nextStatus });
        showToast('Status promo diperbarui.', 'info');
        await refreshData();
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal ubah status promo.', 'error');
      }
    },
    [adminPromos, promos, refreshData, showToast]
  );

  const deletePromo = useCallback(
    async (id: string) => {
      const target = adminPromos.find((p) => p.id === id) || promos.find((p) => p.id === id);
      if (!target?.backendId) return;
      try {
        await api.deleteVoucher(target.backendId);
        showToast('Promo dihapus.', 'info');
        await refreshData();
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal menghapus promo.', 'error');
      }
    },
    [adminPromos, promos, refreshData, showToast]
  );

  const toggleUserStatus = useCallback(
    async (id: string) => {
      try {
        await api.toggleAdminUserStatus(Number(id));
        showToast('Status pengguna diperbarui.', 'info');
        await refreshData();
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal ubah status user.', 'error');
      }
    },
    [refreshData, showToast]
  );

  const verifyPartner = useCallback(
    async (partnerId: number, status: 'verified' | 'rejected') => {
      try {
        await api.verifyAdminPartner(partnerId, status);
        showToast(`Mitra ${status === 'verified' ? 'diverifikasi' : 'ditolak'}.`);
        await refreshData();
      } catch (err) {
        showToast(err instanceof ApiError ? err.message : 'Gagal memverifikasi mitra.', 'error');
      }
    },
    [refreshData, showToast]
  );

  const unreadNotificationsCount = prefs.notifications.filter((n) => !n.read).length;

  return (
    <AppContext.Provider
      value={{
        villas,
        wisataList,
        promos,
        adminVillas,
        adminWisata,
        adminPromos,
        reservations,
        users,
        partners,
        adminDashboard,
        adminReports,
        notifications: prefs.notifications,
        notifEnabled: prefs.notifEnabled,
        reviews,
        currentUser,
        favorites: prefs.favorites,
        claimedVouchers: prefs.claimedVouchers,
        selectedPromoCode: prefs.selectedPromoCode,
        bookingDraft: prefs.bookingDraft,
        toasts,
        unreadNotificationsCount,
        isLoading,
        error,
        refreshData,
        showToast,
        dismissToast,
        login,
        loginAsDemo,
        register,
        logout,
        updateProfile,
        isFavorite,
        toggleFavorite,
        claimVoucher,
        setSelectedPromoCode,
        setNotifEnabled,
        setBookingDraft,
        confirmReservationAndPay,
        resumePayment,
        cancelReservation,
        addReview,
        markNotificationRead,
        markAllNotificationsRead,
        addVilla,
        updateVilla,
        deleteVilla,
        verifyVilla,
        addWisata,
        updateWisata,
        deleteWisata,
        updateReservationStatus,
        addPromo,
        updatePromo,
        togglePromoStatus,
        deletePromo,
        toggleUserStatus,
        verifyPartner,
      }}
    >
      {children}
    </AppContext.Provider>
  );
};

export function useApp(): AppContextValue {
  const ctx = useContext(AppContext);
  if (!ctx) throw new Error('useApp must be used within AppProvider');
  return ctx;
}
