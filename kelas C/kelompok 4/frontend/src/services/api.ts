import {
  AdminDashboardData,
  AdminReportsData,
  AppUser,
  BookingStatus,
  PartnerCommissionsData,
  PartnerDashboardData,
  PartnerItem,
  PaymentMethod,
  Promo,
  Reservation,
  Review,
  SystemStatusData,
  Villa,
  Wisata,
} from '../types';
import { getInitials } from '../utils/format';

export const API_BASE_URL = (
  import.meta.env.VITE_API_BASE_URL || 'https://api.tripstay.me/api/v1'
).replace(/\/$/, '');

const TOKEN_KEY = 'tripstay_token';

interface RawApiRole {
  role_name?: string;
}

interface RawApiUser {
  id: number | string;
  name?: string;
  email?: string;
  phone?: string | null;
  status?: string;
  created_at?: string;
  role?: RawApiRole | null;
  role_name?: string | null;
  partner?: RawApiPartner | null;
}

interface RawApiRoom {
  id: number;
  room_name?: string;
  room_type?: string;
  base_price?: number | string;
  capacity?: number | string;
}

interface RawApiHotelPhoto {
  photo_url: string;
}

interface RawApiFacility {
  name: string;
}

interface RawApiHotel {
  id: number | string;
  slug?: string;
  property_type?: 'villa' | 'hotel' | string;
  name: string;
  location?: string;
  city?: string;
  region?: string;
  address?: string;
  description?: string;
  price_per_night?: number | string;
  default_room_id?: number | null;
  rating?: number | string;
  review_count?: number | string;
  image?: string;
  gallery?: string[];
  photos?: RawApiHotelPhoto[];
  facilities?: Array<string | RawApiFacility>;
  max_guests?: number | string;
  bedrooms?: number | string;
  featured?: boolean | number;
  status?: 'pending' | 'active' | 'inactive' | 'rejected';
  booked_dates?: string[];
  rooms?: RawApiRoom[];
}

interface RawApiWisata {
  id: number | string;
  slug?: string;
  name: string;
  location?: string;
  region?: string;
  ticket_price?: number | string;
  rating?: number | string;
  review_count?: number | string;
  image?: string;
  image_url?: string;
  description?: string;
  open_hours?: string;
  facilities?: string[];
  featured?: boolean | number;
  status?: 'pending' | 'active' | 'inactive' | 'rejected';
}

interface RawApiVoucher {
  id: number | string;
  code: string;
  title?: string;
  subtitle?: string | null;
  discount_type?: 'fixed' | 'percent' | string;
  discount?: number | string;
  max_discount?: number | string | null;
  min_booking?: number | string | null;
  start_date?: string | null;
  end_date?: string | null;
  status?: string;
}

interface RawApiPayment {
  status?: 'pending' | 'paid' | 'failed' | 'refunded';
  method?: string | null;
  payment_type?: string | null;
  midtrans_order_id?: string | null;
}

interface RawApiBooking {
  id: number | string;
  booking_code: string;
  customer_id?: number | string;
  item_type?: string;
  room_id?: number | string | null;
  wisata_id?: number | string | null;
  check_in: string;
  check_out: string;
  guests?: number | string;
  notes?: string | null;
  subtotal?: number | string;
  discount_amount?: number | string;
  service_fee?: number | string;
  total_price?: number | string;
  status: string;
  created_at?: string;
  customer?: {
    user_id?: number | string;
    full_name?: string;
    user?: { name?: string };
  };
  room?: {
    hotel?: RawApiHotel;
  };
  wisata?: RawApiWisata;
  voucher?: { code?: string };
  latest_payment?: RawApiPayment | null;
  payments?: RawApiPayment[];
  review?: { id?: number } | null;
}

interface RawApiReview {
  id: number | string;
  item_id?: number | string;
  item_type?: string;
  customer_name?: string;
  customer?: { full_name?: string };
  rating?: number | string;
  comment?: string | null;
  created_at?: string;
}

interface RawApiPartner {
  id: number | string;
  company_name?: string;
  verify_status?: 'pending' | 'verified' | 'rejected';
  user?: { email?: string; phone?: string | null };
}

export function getAuthToken(): string | null {
  try {
    return localStorage.getItem(TOKEN_KEY) || sessionStorage.getItem(TOKEN_KEY);
  } catch {
    return null;
  }
}

export function setAuthToken(token: string | null, remember = true): void {
  try {
    localStorage.removeItem(TOKEN_KEY);
    sessionStorage.removeItem(TOKEN_KEY);
    if (token) {
      if (remember) {
        localStorage.setItem(TOKEN_KEY, token);
      } else {
        sessionStorage.setItem(TOKEN_KEY, token);
      }
    }
  } catch {
    // Ignore storage restriction errors.
  }
}

export class ApiError extends Error {
  status: number;
  constructor(message: string, status = 500) {
    super(message);
    this.status = status;
  }
}

async function request<T>(path: string, options: RequestInit = {}): Promise<T> {
  const token = getAuthToken();
  const headers: Record<string, string> = {
    Accept: 'application/json',
    ...(options.body ? { 'Content-Type': 'application/json' } : {}),
    ...(options.headers as Record<string, string> | undefined),
  };

  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  const res = await fetch(`${API_BASE_URL}${path}`, {
    ...options,
    headers,
  });

  const payload = (await res.json().catch(() => ({}))) as {
    message?: string;
    errors?: Record<string, string[]>;
  };
  if (!res.ok) {
    const firstError =
      payload?.errors && typeof payload.errors === 'object'
        ? Object.values(payload.errors).flat()[0]
        : undefined;
    throw new ApiError(firstError || payload?.message || `HTTP ${res.status}`, res.status);
  }

  return payload as T;
}

export function mapRoleToFrontend(roleName?: string | null): 'user' | 'partner' | 'admin' | 'staff' {
  if (roleName === 'Admin' || roleName === 'Super_Admin') return 'admin';
  if (roleName === 'Customer_Support') return 'staff';
  if (roleName === 'Partner') return 'partner';
  return 'user';
}

export function mapUser(raw: RawApiUser): AppUser {
  const roleName = raw?.role?.role_name || raw?.role_name || 'Customer';
  return {
    id: String(raw.id),
    backendId: Number(raw.id),
    name: raw.name || 'Pengguna TripStay',
    email: raw.email || '',
    phone: raw.phone || '-',
    role: mapRoleToFrontend(roleName),
    roleName,
    status: raw.status === 'active' ? 'Aktif' : 'Diblokir',
    joinedAt: raw.created_at
      ? new Date(raw.created_at).toLocaleDateString('id-ID', {
          day: 'numeric',
          month: 'short',
          year: 'numeric',
        })
      : 'Terdaftar',
    partnerProfile: raw.partner
      ? {
          id: Number(raw.partner.id),
          companyName: raw.partner.company_name || 'Mitra TripStay',
          verifyStatus: raw.partner.verify_status || 'pending',
        }
      : undefined,
  };
}

export function mapVilla(raw: RawApiHotel): Villa {
  const rooms = Array.isArray(raw.rooms) ? [...raw.rooms] : [];
  rooms.sort((a, b) => Number(a.base_price ?? 0) - Number(b.base_price ?? 0));
  const defaultRoom = rooms.length > 0 ? rooms[0] : null;
  const mappedRooms = rooms.map((r) => ({
    id: Number(r.id),
    name: r.room_name || 'Unit Utama',
    type: r.room_type || (raw.property_type === 'hotel' ? 'Deluxe Room' : 'Entire Villa'),
    price: Number(r.base_price ?? 0),
    capacity: Number(r.capacity ?? raw.max_guests ?? 2),
  }));
  const photos = Array.isArray(raw.gallery)
    ? raw.gallery
    : Array.isArray(raw.photos)
    ? raw.photos.map((p) => p.photo_url)
    : [];
  const primary = raw.image || photos[0] || '/images/villa-sunset.jpg';

  const rawFacilities = Array.isArray(raw.facilities)
    ? raw.facilities.map((f) => (typeof f === 'string' ? f : f.name))
    : [];

  return {
    id: raw.slug || String(raw.id),
    backendId: Number(raw.id),
    defaultRoomId: Number(raw.default_room_id || defaultRoom?.id || 0) || undefined,
    propertyType: raw.property_type === 'hotel' ? 'hotel' : 'villa',
    rooms: mappedRooms,
    slug: raw.slug,
    name: raw.name,
    location: raw.location || raw.city || '',
    region: raw.region || 'Jawa Barat',
    address: raw.address || '',
    pricePerNight: Number(raw.price_per_night ?? defaultRoom?.base_price ?? 0),
    rating: Number(raw.rating ?? 0),
    reviewCount: Number(raw.review_count ?? 0),
    image: primary,
    gallery: photos.length > 0 ? photos : [primary],
    description: raw.description || '',
    facilities: rawFacilities,
    maxGuests: Number(raw.max_guests ?? 4),
    bedrooms: Number(raw.bedrooms ?? 2),
    featured: Boolean(raw.featured),
    status: raw.status || 'active',
    bookedDates: Array.isArray(raw.booked_dates) ? raw.booked_dates : [],
  };
}

export function mapWisata(raw: RawApiWisata): Wisata {
  return {
    id: raw.slug || String(raw.id),
    backendId: Number(raw.id),
    slug: raw.slug,
    name: raw.name,
    location: raw.location || '',
    region: raw.region || 'Jawa Barat',
    ticketPrice: Number(raw.ticket_price ?? 0),
    rating: Number(raw.rating ?? 0),
    reviewCount: Number(raw.review_count ?? 0),
    image: raw.image || raw.image_url || '/images/wisata-dreamland.jpg',
    description: raw.description || '',
    openHours: raw.open_hours || '07.00 - 17.00 WIB',
    facilities: Array.isArray(raw.facilities) ? raw.facilities : [],
    featured: Boolean(raw.featured),
    status: raw.status || 'active',
  };
}

export function mapPromo(raw: RawApiVoucher): Promo {
  const statusMap: Record<string, Promo['status']> = {
    active: 'Aktif',
    draft: 'Draft',
    inactive: 'Nonaktif',
  };
  const endDateStr = raw.end_date
    ? new Date(String(raw.end_date).slice(0, 10) + 'T00:00:00').toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
      })
    : '31 Des 2026';

  return {
    id: String(raw.id),
    backendId: Number(raw.id),
    code: raw.code,
    title: raw.title || raw.code,
    subtitle: raw.subtitle || '',
    discountType: raw.discount_type === 'percent' ? 'percent' : 'fixed',
    discountValue: Number(raw.discount ?? 0),
    maxDiscount: raw.max_discount !== null && raw.max_discount !== undefined ? Number(raw.max_discount) : undefined,
    minTransaction: Number(raw.min_booking ?? 0),
    validUntil: endDateStr,
    validFromRaw: raw.start_date ? String(raw.start_date).slice(0, 10) : undefined,
    validUntilRaw: raw.end_date ? String(raw.end_date).slice(0, 10) : undefined,
    status: statusMap[raw.status || 'active'] || 'Aktif',
    badgeLabel: raw.discount_type === 'percent' ? `DISKON ${Number(raw.discount)}%` : 'POTONGAN LANGSUNG',
    terms: [
      `Minimal transaksi Rp${Number(raw.min_booking ?? 0).toLocaleString('id-ID')}.`,
      `Berlaku s.d. ${endDateStr}.`,
    ],
  };
}

export function mapBackendBookingStatus(status: string): BookingStatus {
  switch (status) {
    case 'paid':
    case 'confirmed':
    case 'checked_in':
      return 'Dikonfirmasi';
    case 'completed':
      return 'Selesai';
    case 'cancelled':
      return 'Dibatalkan';
    default:
      return 'Menunggu';
  }
}

export function mapFrontendStatusToBackend(status: BookingStatus): string {
  switch (status) {
    case 'Dikonfirmasi':
      return 'confirmed';
    case 'Selesai':
      return 'completed';
    case 'Dibatalkan':
      return 'cancelled';
    default:
      return 'pending';
  }
}

export function mapReservation(raw: RawApiBooking): Reservation {
  const isWisata = raw.item_type === 'wisata';
  const hotel = raw.room?.hotel;
  const wisata = raw.wisata;
  const primaryPhoto = hotel?.photos?.[0]?.photo_url;
  const payment = raw.latest_payment || (Array.isArray(raw.payments) ? raw.payments[0] : null);

  const methodRaw = `${payment?.method || ''} ${payment?.payment_type || ''}`.toLowerCase();
  const paymentMethod: PaymentMethod =
    methodRaw.includes('bank') || methodRaw.includes('echannel') || methodRaw.includes('permata')
      ? 'Transfer Bank'
      : methodRaw.includes('wallet') || methodRaw.includes('gopay') || methodRaw.includes('dana') || methodRaw.includes('shopeepay')
      ? 'E-Wallet (OVO, DANA, GoPay)'
      : methodRaw.includes('kartu') || methodRaw.includes('credit')
      ? 'Kartu Kredit / Debit'
      : 'QRIS';

  return {
    id: String(raw.id),
    backendId: Number(raw.id),
    bookingCode: raw.booking_code,
    userId: String(raw.customer?.user_id || raw.customer_id || ''),
    userName: raw.customer?.full_name || raw.customer?.user?.name || 'Tamu TripStay',
    itemId: isWisata
      ? wisata?.slug || String(raw.wisata_id || '')
      : hotel?.slug || String(hotel?.id || raw.room_id || ''),
    itemType: isWisata ? 'wisata' : 'villa',
    itemName: isWisata ? wisata?.name || 'Paket Wisata' : hotel?.name || 'Villa TripStay',
    itemLocation: isWisata ? wisata?.location || '' : hotel?.city || '',
    itemImage: isWisata
      ? wisata?.image_url || '/images/wisata-dreamland.jpg'
      : primaryPhoto || '/images/villa-sunset.jpg',
    checkIn: String(raw.check_in).slice(0, 10),
    checkOut: String(raw.check_out).slice(0, 10),
    guests: Number(raw.guests ?? 1),
    notes: raw.notes || undefined,
    subtotal: Number(raw.subtotal ?? 0),
    discount: Number(raw.discount_amount ?? 0),
    serviceFee: Number(raw.service_fee ?? 0),
    total: Number(raw.total_price ?? 0),
    promoCode: raw.voucher?.code,
    paymentMethod,
    paymentStatus: payment?.status || 'pending',
    midtransOrderId: payment?.midtrans_order_id || undefined,
    status: mapBackendBookingStatus(raw.status),
    createdAt: raw.created_at
      ? new Date(raw.created_at).toLocaleDateString('id-ID', {
          day: 'numeric',
          month: 'short',
          year: 'numeric',
        })
      : 'Hari ini',
    reviewed: Boolean(raw.review),
  };
}

export function mapReview(raw: RawApiReview, villas: Villa[], wisataList: Wisata[]): Review {
  const userName = raw.customer_name || raw.customer?.full_name || 'Traveler TripStay';
  const itemType = raw.item_type === 'wisata' ? 'wisata' : 'villa';
  const numericItemId = Number(raw.item_id || 0);
  let matchedSlug = String(numericItemId || '');
  if (itemType === 'villa') {
    matchedSlug = villas.find((v) => v.backendId === numericItemId)?.id || matchedSlug;
  } else {
    matchedSlug = wisataList.find((w) => w.backendId === numericItemId)?.id || matchedSlug;
  }

  return {
    id: String(raw.id),
    itemId: matchedSlug,
    itemType,
    userName,
    userInitials: getInitials(userName),
    rating: Number(raw.rating ?? 5),
    comment: raw.comment || '',
    date: raw.created_at
      ? new Date(raw.created_at).toLocaleDateString('id-ID', {
          day: 'numeric',
          month: 'short',
          year: 'numeric',
        })
      : 'Baru saja',
  };
}

export function mapPartner(raw: RawApiPartner): PartnerItem {
  return {
    id: Number(raw.id),
    companyName: raw.company_name || 'Mitra Properti',
    email: raw.user?.email || '-',
    phone: raw.user?.phone || '-',
    verifyStatus: raw.verify_status || 'pending',
  };
}

export const api = {
  async login(email: string, password: string, remember = true) {
    const res = await request<{ data: { user: RawApiUser; role: string; token: string } }>('/auth/login', {
      method: 'POST',
      body: JSON.stringify({ email, password }),
    });
    setAuthToken(res.data.token, remember);
    return mapUser({ ...res.data.user, role_name: res.data.role });
  },

  async register(
    name: string,
    email: string,
    password: string,
    phone = '',
    accountType: 'customer' | 'partner' = 'customer',
    companyName = ''
  ) {
    const res = await request<{ data: { user: RawApiUser; role: string; token: string } }>('/auth/register', {
      method: 'POST',
      body: JSON.stringify({
        name,
        email,
        phone: phone || null,
        password,
        password_confirmation: password,
        account_type: accountType,
        company_name: accountType === 'partner' ? companyName : undefined,
      }),
    });
    setAuthToken(res.data.token, true);
    return mapUser({ ...res.data.user, role_name: res.data.role });
  },

  async me() {
    const res = await request<{ data: { user: RawApiUser; role: string } }>('/auth/me');
    return mapUser({ ...res.data.user, role_name: res.data.role });
  },

  async updateProfile(name: string, email: string, phone: string) {
    const res = await request<{ data: RawApiUser }>('/auth/profile', {
      method: 'PUT',
      body: JSON.stringify({ name, email, phone }),
    });
    return mapUser(res.data);
  },

  async logout() {
    try {
      await request('/auth/logout', { method: 'POST' });
    } finally {
      setAuthToken(null);
    }
  },

  async fetchVillas() {
    const res = await request<{ data: RawApiHotel[] }>('/villas');
    return (res.data || []).map(mapVilla);
  },

  async fetchWisata() {
    const res = await request<{ data: RawApiWisata[] }>('/wisata');
    return (res.data || []).map(mapWisata);
  },

  async fetchVouchers(all = false) {
    const endpoint = all ? '/admin/vouchers' : '/vouchers';
    const res = await request<{ data: RawApiVoucher[] }>(endpoint);
    return (res.data || []).map(mapPromo);
  },

  async validateVoucher(code: string, subtotal: number) {
    const res = await request<{ data: { voucher: RawApiVoucher; discount_amount: number } }>('/vouchers/validate', {
      method: 'POST',
      body: JSON.stringify({ code, subtotal }),
    });
    return {
      promo: mapPromo(res.data.voucher),
      discountAmount: Number(res.data.discount_amount),
    };
  },

  async fetchReviews(villas: Villa[], wisataList: Wisata[]) {
    const res = await request<{ data: RawApiReview[] }>('/reviews');
    return (res.data || []).map((r) => mapReview(r, villas, wisataList));
  },

  async fetchBookings() {
    const res = await request<{ data: RawApiBooking[] }>('/bookings');
    return (res.data || []).map(mapReservation);
  },

  async createBooking(payload: {
    item_type: 'villa' | 'wisata';
    room_id?: number;
    villa_id?: number;
    wisata_id?: number;
    check_in: string;
    check_out: string;
    guests: number;
    notes?: string;
    voucher_code?: string;
  }) {
    const res = await request<{ data: RawApiBooking }>('/bookings', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    return mapReservation(res.data);
  },

  async createSnapPayment(bookingId: number, method: string) {
    const res = await request<{
      data: {
        already_paid?: boolean;
        snap_token?: string;
        redirect_url?: string;
        midtrans_order_id?: string;
        booking: RawApiBooking;
      };
    }>('/payments/snap', {
      method: 'POST',
      body: JSON.stringify({ booking_id: bookingId, method }),
    });
    return res.data;
  },

  async syncPayment(idOrOrderId: string) {
    const res = await request<{ data: { payment: RawApiPayment; booking: RawApiBooking } }>(
      `/payments/${encodeURIComponent(idOrOrderId)}/sync`
    );
    return {
      payment: res.data.payment,
      reservation: mapReservation(res.data.booking),
    };
  },

  async cancelBooking(bookingId: number) {
    await request(`/bookings/${bookingId}/cancel`, { method: 'PATCH' });
  },

  async createReview(bookingId: number, rating: number, comment: string) {
    await request('/reviews', {
      method: 'POST',
      body: JSON.stringify({ booking_id: bookingId, rating, comment }),
    });
  },

  async fetchAdminDashboard() {
    const res = await request<{ data: AdminDashboardData }>('/admin/dashboard');
    return res.data;
  },

  async fetchAdminReports() {
    const res = await request<{ data: AdminReportsData }>('/admin/reports');
    return res.data;
  },

  async fetchAdminHotels() {
    const res = await request<{ data: RawApiHotel[] }>('/admin/hotels');
    return (res.data || []).map(mapVilla);
  },

  async verifyHotel(id: number, status: 'active' | 'rejected') {
    await request(`/admin/hotels/${id}/verify`, {
      method: 'PATCH',
      body: JSON.stringify({ status }),
    });
  },

  async createAdminHotel(payload: Record<string, unknown>) {
    const res = await request<{ data: RawApiHotel }>('/admin/hotels', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    return mapVilla(res.data);
  },

  async updateAdminHotel(id: number, payload: Record<string, unknown>) {
    const res = await request<{ data: RawApiHotel }>(`/admin/hotels/${id}`, {
      method: 'PUT',
      body: JSON.stringify(payload),
    });
    return mapVilla(res.data);
  },

  async deleteAdminHotel(id: number) {
    await request(`/admin/hotels/${id}`, { method: 'DELETE' });
  },

  async fetchAdminWisata() {
    const res = await request<{ data: RawApiWisata[] }>('/admin/wisata');
    return (res.data || []).map(mapWisata);
  },

  async createAdminWisata(payload: Record<string, unknown>) {
    const res = await request<{ data: RawApiWisata }>('/admin/wisata', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    return mapWisata(res.data);
  },

  async updateAdminWisata(id: number, payload: Record<string, unknown>) {
    const res = await request<{ data: RawApiWisata }>(`/admin/wisata/${id}`, {
      method: 'PUT',
      body: JSON.stringify(payload),
    });
    return mapWisata(res.data);
  },

  async deleteAdminWisata(id: number) {
    await request(`/admin/wisata/${id}`, { method: 'DELETE' });
  },

  async updateBookingStatus(id: number, status: string) {
    await request(`/admin/bookings/${id}/status`, {
      method: 'PATCH',
      body: JSON.stringify({ status }),
    });
  },

  async createVoucher(payload: Record<string, unknown>) {
    const res = await request<{ data: RawApiVoucher }>('/admin/vouchers', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    return mapPromo(res.data);
  },

  async updateVoucher(id: number, payload: Record<string, unknown>) {
    const res = await request<{ data: RawApiVoucher }>(`/admin/vouchers/${id}`, {
      method: 'PUT',
      body: JSON.stringify(payload),
    });
    return mapPromo(res.data);
  },

  async deleteVoucher(id: number) {
    await request(`/admin/vouchers/${id}`, { method: 'DELETE' });
  },

  async fetchAdminUsers() {
    const res = await request<{ data: RawApiUser[] }>('/admin/users');
    return (res.data || []).map(mapUser);
  },

  async toggleAdminUserStatus(id: number) {
    const res = await request<{ data: RawApiUser }>(`/admin/users/${id}/status`, { method: 'PATCH' });
    return mapUser(res.data);
  },

  async fetchAdminPartners() {
    const res = await request<{ data: RawApiPartner[] }>('/admin/partners');
    return (res.data || []).map(mapPartner);
  },

  async verifyAdminPartner(id: number, verifyStatus: 'verified' | 'rejected') {
    const res = await request<{ data: RawApiPartner }>(`/admin/partners/${id}/verify`, {
      method: 'PATCH',
      body: JSON.stringify({ verify_status: verifyStatus }),
    });
    return mapPartner(res.data);
  },

  async uploadImage(file: File): Promise<string> {
    const token = getAuthToken();
    const form = new FormData();
    form.append('image', file);
    const res = await fetch(`${API_BASE_URL}/uploads/image`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: form,
    });
    const payload = (await res.json().catch(() => ({}))) as {
      message?: string;
      errors?: Record<string, string[]>;
      data?: { url?: string };
    };
    if (!res.ok) {
      const firstError =
        payload?.errors && typeof payload.errors === 'object'
          ? Object.values(payload.errors).flat()[0]
          : undefined;
      throw new ApiError(firstError || payload?.message || `HTTP ${res.status}`, res.status);
    }
    if (!payload.data?.url) {
      throw new ApiError('Server tidak mengembalikan URL gambar.', 500);
    }
    return payload.data.url;
  },

  async createAdminStaff(payload: {
    name: string;
    email: string;
    phone?: string;
    password: string;
    role_name: 'Admin' | 'Customer_Support' | 'Super_Admin';
  }) {
    const res = await request<{ data: RawApiUser }>('/admin/staff', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    return mapUser(res.data);
  },

  async fetchAdminSystemStatus() {
    const res = await request<{ data: SystemStatusData }>('/admin/system-status');
    return res.data;
  },

  async fetchPartnerDashboard(): Promise<PartnerDashboardData> {
    const res = await request<{
      data: Omit<PartnerDashboardData, 'recent_bookings'> & { recent_bookings: RawApiBooking[] };
    }>('/partner/dashboard');
    return {
      ...res.data,
      recent_bookings: (res.data.recent_bookings || []).map(mapReservation),
    };
  },

  async fetchPartnerProperties() {
    const res = await request<{ data: RawApiHotel[] }>('/partner/properties');
    return (res.data || []).map(mapVilla);
  },

  async createPartnerProperty(payload: Record<string, unknown>) {
    const res = await request<{ data: RawApiHotel }>('/partner/properties', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    return mapVilla(res.data);
  },

  async updatePartnerProperty(id: number, payload: Record<string, unknown>) {
    const res = await request<{ data: RawApiHotel }>(`/partner/properties/${id}`, {
      method: 'PUT',
      body: JSON.stringify(payload),
    });
    return mapVilla(res.data);
  },

  async deletePartnerProperty(id: number) {
    await request(`/partner/properties/${id}`, { method: 'DELETE' });
  },

  async fetchPartnerWisata() {
    const res = await request<{ data: RawApiWisata[] }>('/partner/wisata');
    return (res.data || []).map(mapWisata);
  },

  async createPartnerWisata(payload: Record<string, unknown>) {
    const res = await request<{ data: RawApiWisata }>('/partner/wisata', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    return mapWisata(res.data);
  },

  async updatePartnerWisata(id: number, payload: Record<string, unknown>) {
    const res = await request<{ data: RawApiWisata }>(`/partner/wisata/${id}`, {
      method: 'PUT',
      body: JSON.stringify(payload),
    });
    return mapWisata(res.data);
  },

  async deletePartnerWisata(id: number) {
    await request(`/partner/wisata/${id}`, { method: 'DELETE' });
  },

  async fetchPartnerVouchers() {
    const res = await request<{ data: RawApiVoucher[] }>('/partner/vouchers');
    return (res.data || []).map(mapPromo);
  },

  async createPartnerVoucher(payload: Record<string, unknown>) {
    const res = await request<{ data: RawApiVoucher }>('/partner/vouchers', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    return mapPromo(res.data);
  },

  async updatePartnerVoucher(id: number, payload: Record<string, unknown>) {
    const res = await request<{ data: RawApiVoucher }>(`/partner/vouchers/${id}`, {
      method: 'PUT',
      body: JSON.stringify(payload),
    });
    return mapPromo(res.data);
  },

  async deletePartnerVoucher(id: number) {
    await request(`/partner/vouchers/${id}`, { method: 'DELETE' });
  },

  async fetchPartnerBookings() {
    const res = await request<{ data: RawApiBooking[] }>('/partner/bookings');
    return (res.data || []).map(mapReservation);
  },

  async fetchPartnerCommissions() {
    const res = await request<{ data: PartnerCommissionsData }>('/partner/commissions');
    return res.data;
  },
};
