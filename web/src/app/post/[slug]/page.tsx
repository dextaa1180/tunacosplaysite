import type { Metadata } from "next";
import Link from "next/link";
import { Photos, Videos } from "@/components/Gallery";
import { Img } from "@/components/Img";
import { BookmarkButton, Downloads } from "@/components/PostActions";
import { PostGrid } from "@/components/PostGrid";
import { getPost } from "@/lib/api";

export async function generateMetadata({ params }: PageProps<"/post/[slug]">): Promise<Metadata> {
  const post = await getPost((await params).slug);
  return { title: post.title, description: post.description ?? `${post.title} oleh ${post.cosplayer.name}` };
}

export default async function PostPage({ params }: PageProps<"/post/[slug]">) {
  const post = await getPost((await params).slug);
  const photos = post.media.filter((item) => item.type === "image");
  const videos = post.media.filter((item) => item.type === "video");
  const facts: [string, React.ReactNode][] = [
    ["Cosplayer", <Link key="c" href={`/cosplayer/${post.cosplayer.slug}`}>{post.cosplayer.name}</Link>],
    ["Karakter", post.character],
    ["Seri", post.series && <Link href={`/seri/${post.series.slug}`}>{post.series.name}</Link>],
    ["Kategori", post.category && <Link href={`/kategori/${post.category.slug}`}>{post.category.name}</Link>],
    ["Isi set", `${post.photoCount} foto${post.videoCount ? `, ${post.videoCount} video` : ""}`],
    ["Ukuran", post.fileSize],
  ];

  return (
    <>
      <article className="panel">
        {post.heroImage && <Img src={post.heroImage} alt="" eager className="mb-3 aspect-[12/5] w-full rounded-md object-cover" />}
        <h1 className="panel-title text-xl">{post.title}</h1>
        <div className="flex gap-4">
          <Img src={post.thumbnail} alt={`Poster ${post.title}`} eager className="aspect-[2/3] w-28 shrink-0 self-start rounded-md object-cover sm:w-40" />
          <dl className="grid flex-1 grid-cols-[auto_1fr] content-start gap-x-4 gap-y-1.5 text-sm">
            {facts.filter(([, value]) => value).map(([label, value]) => (
              <div key={label} className="contents">
                <dt className="text-muted">{label}</dt>
                <dd className="font-semibold [&_a]:text-sky">{value}</dd>
              </div>
            ))}
          </dl>
        </div>
        {post.description && <p className="mt-3 whitespace-pre-line text-sm">{post.description}</p>}
        {post.tags.length > 0 && (
          <div className="mt-3 flex flex-wrap gap-2">
            {post.tags.map((tag) => <Link key={tag} href={`/tag/${encodeURIComponent(tag)}`} className="pill">{tag}</Link>)}
          </div>
        )}
        <div className="mt-4">
          <BookmarkButton key={post.slug} item={{ slug: post.slug, title: post.title, cosplayer: post.cosplayer.name, thumbnail: post.thumbnail }} />
        </div>
      </article>
      {videos.length > 0 && (
        <section className="panel">
          <h2 className="panel-title">Video</h2>
          <Videos media={videos} />
        </section>
      )}
      <section className="panel">
        <h2 className="panel-title">Pratinjau foto</h2>
        {photos.length > 0 ? <Photos key={post.slug} media={photos} /> : <p className="text-sm text-muted">Pratinjau belum diunggah.</p>}
      </section>
      <section className="panel">
        <h2 className="panel-title">Unduhan</h2>
        <Downloads slug={post.slug} links={post.downloads} password={post.unzipPassword} />
      </section>
      {post.related.length > 0 && (
        <section className="panel">
          <h2 className="panel-title">Set lainnya</h2>
          <PostGrid posts={post.related} />
        </section>
      )}
    </>
  );
}
