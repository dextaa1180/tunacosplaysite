import type { Metadata } from "next";
import { RankingList, RankingTabs } from "@/components/Ranking";
import { getRankings } from "@/lib/api";

export const metadata: Metadata = { title: "Peringkat" };

export default async function Rankings({ searchParams }: PageProps<"/peringkat">) {
  const { hari } = await searchParams;
  const days = [1, 3, 7].includes(Number(hari)) ? Number(hari) : 1;
  return (
    <section className="panel">
      <h1 className="panel-title">Peringkat</h1>
      <RankingTabs days={days} path="/peringkat" />
      <RankingList posts={await getRankings(days)} />
    </section>
  );
}
