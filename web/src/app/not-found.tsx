import Link from "next/link";

export default function NotFound() {
  return (
    <section className="panel text-center">
      <h1 className="mb-2 text-lg font-bold">Halaman tidak ditemukan</h1>
      <p className="mb-4 text-sm text-muted">Set ini mungkin sudah dihapus atau belum diterbitkan.</p>
      <Link href="/terbaru" className="button">Lihat set terbaru</Link>
    </section>
  );
}
