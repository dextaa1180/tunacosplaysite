"use client";

export default function ErrorPage({ reset }: { error: Error; reset: () => void }) {
  return (
    <section className="panel text-center">
      <h1 className="mb-2 text-lg font-bold">Data belum bisa dimuat</h1>
      <p className="mb-4 text-sm text-muted">Server data tidak menjawab. Coba lagi sebentar lagi.</p>
      <button type="button" className="button" onClick={reset}>Coba lagi</button>
    </section>
  );
}
