import Link from "next/link";
import { PostGrid } from "./PostGrid";
import { listPosts } from "@/lib/api";

/** Daftar post berhalaman, dipakai halaman terbaru, kategori, seri, tag, cosplayer, dan pencarian. */
export async function Listing({
  title, path, page, filter, query,
}: {
  title: string;
  path: string;
  page?: string;
  filter: Record<string, string>;
  query?: Record<string, string>;
}) {
  const current = Math.max(1, Math.floor(Number(page)) || 1);
  const { data, meta } = await listPosts({ ...filter, page: current });
  const href = (target: number) => `${path}?${new URLSearchParams({ ...query, page: String(target) })}`;

  return (
    <section className="panel">
      <h1 className="panel-title">{title}</h1>
      <PostGrid posts={data} empty="Tidak ada post yang cocok. Coba kata kunci atau kategori lain." />
      {meta.last_page > 1 && (
        <nav aria-label="Halaman" className="mt-4 flex items-center justify-between gap-3 text-sm">
          {current > 1 ? <Link className="pill" href={href(current - 1)}>Sebelumnya</Link> : <span />}
          <span className="text-muted">Halaman {meta.current_page} dari {meta.last_page}</span>
          {current < meta.last_page ? <Link className="pill" href={href(current + 1)}>Berikutnya</Link> : <span />}
        </nav>
      )}
    </section>
  );
}
