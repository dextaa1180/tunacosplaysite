import type { Metadata } from "next";
import { Img } from "@/components/Img";
import { Listing } from "@/components/Listing";
import { getCosplayer } from "@/lib/api";

export async function generateMetadata({ params }: PageProps<"/cosplayer/[slug]">): Promise<Metadata> {
  return { title: (await getCosplayer((await params).slug)).name };
}

export default async function CosplayerPage({ params, searchParams }: PageProps<"/cosplayer/[slug]">) {
  const { slug } = await params;
  const { page } = await searchParams;
  const person = await getCosplayer(slug);

  return (
    <>
      <section className="panel flex items-center gap-4">
        <Img src={person.avatar} alt="" eager className="size-20 shrink-0 rounded-full object-cover" />
        <div className="min-w-0">
          <p className="text-lg font-bold">{person.name}</p>
          <p className="text-sm text-muted">{person.posts} set, {person.views.toLocaleString("id-ID")} dilihat</p>
          {person.bio && <p className="mt-1 text-sm">{person.bio}</p>}
          {person.socialUrl && (
            <a href={person.socialUrl} target="_blank" rel="noopener noreferrer" className="text-sm font-semibold text-sky">Media sosial</a>
          )}
        </div>
      </section>
      <Listing title={`Set ${person.name}`} path={`/cosplayer/${person.slug}`} page={page as string} filter={{ cosplayer: person.slug }} />
    </>
  );
}
