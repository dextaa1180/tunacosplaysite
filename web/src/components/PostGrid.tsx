import Link from "next/link";
import { Img } from "./Img";
import { Pending } from "./Pending";
import type { PostCard } from "@/lib/api";

export function PostGrid({ posts, empty = "Belum ada post di sini." }: { posts: PostCard[]; empty?: string }) {
  if (!posts.length) return <p className="py-6 text-center text-muted">{empty}</p>;

  return (
    <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
      {posts.map((post) => (
        <li key={post.slug}>
          <Link href={`/post/${post.slug}`} className="group block">
            <div className="relative aspect-[2/3] overflow-hidden rounded-md bg-raised">
              <Img src={post.thumbnail} alt="" className="h-full w-full object-cover transition-transform duration-200 group-hover:scale-105" />
              <span className="absolute bottom-0 left-0 rounded-tr-md bg-blue px-2 py-1 text-xs font-bold text-white">
                {post.photoCount} foto{post.videoCount > 0 ? `, ${post.videoCount} video` : ""}
              </span>
              <Pending className="absolute inset-0 m-auto size-8 text-white" />
            </div>
            <h3 className="mt-2 line-clamp-2 text-sm font-semibold group-hover:text-sky">{post.title}</h3>
            <p className="truncate text-xs text-muted">{post.cosplayer.name}</p>
          </Link>
        </li>
      ))}
    </ul>
  );
}
