import Link from "next/link";
import { Img } from "@/components/Img";
import { Resume } from "@/components/Library";
import { PostGrid } from "@/components/PostGrid";
import { RankingList, RankingTabs } from "@/components/Ranking";
import { getCosplayers, getRankings, listPosts } from "@/lib/api";

export default async function Home({ searchParams }: PageProps<"/">) {
  const { hari } = await searchParams;
  const days = [1, 3, 7].includes(Number(hari)) ? Number(hari) : 1;
  const [ranking, latest, cosplayers] = await Promise.all([getRankings(days), listPosts({ per_page: 12 }), getCosplayers()]);

  return (
    <>
      <section className="panel">
        <h1 className="panel-title">TunaCosplay</h1>
        <p className="text-sm text-muted">Galeri set foto dan video cosplayer. Cari berdasarkan cosplayer, karakter, atau seri.</p>
      </section>
      <Resume />
      <section className="panel">
        <h2 className="mb-3 text-lg font-bold">Peringkat TunaCosplay</h2>
        <RankingTabs days={days} path="/" />
        <RankingList posts={ranking.slice(0, 6)} />
      </section>
      <section className="panel">
        <h2 className="panel-title">Terbaru</h2>
        <PostGrid posts={latest.data} />
        <Link href="/terbaru" className="button mt-4 w-full">Lihat semua set</Link>
      </section>
      {cosplayers.length > 0 && (
        <section className="panel">
          <h2 className="panel-title">Cosplayer populer</h2>
          <ul className="grid grid-cols-3 gap-3 sm:grid-cols-6">
            {cosplayers.slice(0, 6).map((person) => (
              <li key={person.slug}>
                <Link href={`/cosplayer/${person.slug}`} className="block text-center text-sm font-semibold hover:text-sky">
                  <Img src={person.avatar} alt="" className="mx-auto mb-1.5 size-16 rounded-full object-cover" />
                  <span className="line-clamp-2">{person.name}</span>
                </Link>
              </li>
            ))}
          </ul>
        </section>
      )}
    </>
  );
}
