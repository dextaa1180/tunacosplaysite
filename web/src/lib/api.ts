import { notFound } from "next/navigation";

export type Ref = { name: string; slug: string };

export type PostCard = {
  slug: string;
  title: string;
  cosplayer: Ref;
  category: Ref | null;
  character: string | null;
  series: Ref | null;
  tags: string[];
  thumbnail: string | null;
  photoCount: number;
  videoCount: number;
  views: number;
  periodViews?: number;
  publishedAt: string;
};

export type Media = { id: number; type: "image" | "video"; url: string; poster: string | null; alt: string };

export type Post = PostCard & {
  heroImage: string | null;
  description: string | null;
  fileSize: string | null;
  unzipPassword: string | null;
  media: Media[];
  downloads: { provider: string; url: string }[];
  related: PostCard[];
};

export type Cosplayer = {
  name: string;
  slug: string;
  avatar: string | null;
  bio: string | null;
  socialUrl: string | null;
  posts: number;
  views: number;
  photos: number;
  videos: number;
};

export type Category = Ref & { count: number };

export type Page<T> = { data: T[]; meta: { current_page: number; last_page: number; total: number } };

const base = `${process.env.API_URL ?? "http://127.0.0.1:8000"}/api/v1`;

async function get<T>(path: string): Promise<T> {
  const response = await fetch(base + path, { cache: "no-store", headers: { Accept: "application/json" } });
  // 422: parameter alamat yang tidak valid diperlakukan seperti halaman yang tidak ada.
  if (response.status === 404 || response.status === 422) notFound();
  if (!response.ok) throw new Error(`API ${path} menjawab ${response.status}`);
  return response.json() as Promise<T>;
}

export function listPosts(params: Record<string, string | number | undefined>) {
  const query = new URLSearchParams();
  for (const [key, value] of Object.entries(params)) {
    if (value !== undefined && value !== "") query.set(key, String(value));
  }
  return get<Page<PostCard>>(`/posts?${query}`);
}

export const getPost = async (slug: string) => (await get<{ data: Post }>(`/posts/${encodeURIComponent(slug)}`)).data;
export const getRankings = async (days: number) => (await get<{ data: PostCard[] }>(`/rankings?days=${days}`)).data;
export const getCosplayers = async () => (await get<{ data: Cosplayer[] }>("/cosplayers")).data;
export const getCosplayer = async (slug: string) =>
  (await get<{ data: Cosplayer }>(`/cosplayers/${encodeURIComponent(slug)}`)).data;
export const getCategories = async () => (await get<{ data: Category[] }>("/categories")).data;
