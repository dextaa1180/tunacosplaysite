import Link from "next/link";
import { Img } from "./Img";
import type { PostCard } from "@/lib/api";

export const PERIODS = [
  { days: 1, label: "Harian" },
  { days: 3, label: "3 hari" },
  { days: 7, label: "Mingguan" },
];

export function RankingTabs({ days, path }: { days: number; path: string }) {
  return (
    <div className="mb-3 grid grid-cols-3 overflow-hidden rounded-md border border-line">
      {PERIODS.map((period) => (
        <Link
          key={period.days}
          href={`${path}?hari=${period.days}`}
          scroll={false}
          aria-current={period.days === days ? "true" : undefined}
          className={`py-2.5 text-center text-sm font-bold ${period.days === days ? "bg-blue text-white" : "hover:bg-raised"}`}
        >
          {period.label}
        </Link>
      ))}
    </div>
  );
}

export function RankingList({ posts }: { posts: PostCard[] }) {
  if (!posts.length) return <p className="py-6 text-center text-muted">Belum ada peringkat.</p>;

  return (
    <ol className="grid gap-3 sm:grid-cols-2">
      {posts.map((post, index) => (
        <li key={post.slug}>
          <Link href={`/post/${post.slug}`} className="group flex gap-3 rounded-md border border-line p-2 hover:border-blue">
            <div className="relative w-24 shrink-0">
              <Img src={post.thumbnail} alt="" className="aspect-[2/3] w-full rounded object-cover" />
              <span className="absolute left-0 top-0 rounded-br-md rounded-tl bg-blue px-2.5 py-0.5 text-sm font-bold text-white">
                {index + 1}
              </span>
            </div>
            <div className="min-w-0 self-center">
              <h3 className="line-clamp-2 text-sm font-bold group-hover:text-sky">{post.title}</h3>
              <p className="mt-1 truncate text-xs text-muted">{post.cosplayer.name}</p>
              <p className="text-xs text-muted">{(post.periodViews ?? post.views).toLocaleString("id-ID")} dilihat</p>
            </div>
          </Link>
        </li>
      ))}
    </ol>
  );
}
