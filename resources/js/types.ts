export type AuthUser = {
    id: string;
    name: string;
    email: string | null;
    phone: string;
    clinic_name: string;
    role: 'admin' | 'customer';
    is_admin: boolean;
};

export type SharedProps = {
    appName: string;
    auth: { user: AuthUser | null };
    flash: { success?: string; error?: string; room_saved?: { name: string; action: string }; show_booking_access?: boolean };
    errors?: Record<string, string>;
};

export type RoomPhoto = { id: string; url: string; alt_text: string | null; is_cover?: boolean };
export type Room = {
    id: string;
    name: string;
    slug: string;
    description: string;
    capacity: number;
    price_per_hour: number;
    amenities: string[];
    is_active: boolean;
    photos: RoomPhoto[];
    operating_hours?: Array<{ weekday: number; opens_at: string; closes_at: string; is_closed: boolean }>;
};

export type Pagination<T> = {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
    current_page: number;
    last_page: number;
    total: number;
};
