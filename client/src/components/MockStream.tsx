import { useEffect, useRef } from 'react';

/**
 * Phase 10 placeholder video: an animated canvas standing in for the kitchen
 * camera until WebRTC is integrated. It is labelled as simulated on-screen.
 */
export function MockStream({ title }: { title: string }) {
  const ref = useRef<HTMLCanvasElement>(null);

  useEffect(() => {
    const canvas = ref.current;
    const ctx = canvas?.getContext('2d');
    if (!canvas || !ctx) return;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let raf = 0;
    const steam = Array.from({ length: 36 }, () => ({ x: Math.random(), y: Math.random(), r: 6 + Math.random() * 14, s: 0.0015 + Math.random() * 0.003 }));

    const draw = (t: number) => {
      const w = (canvas.width = canvas.clientWidth * devicePixelRatio);
      const h = (canvas.height = canvas.clientHeight * devicePixelRatio);
      const g = ctx.createLinearGradient(0, 0, 0, h);
      g.addColorStop(0, '#1c2a22');
      g.addColorStop(1, '#0d1510');
      ctx.fillStyle = g;
      ctx.fillRect(0, 0, w, h);

      // Counter, two pans with a warm glow
      ctx.fillStyle = '#3a3028';
      ctx.fillRect(0, h * 0.72, w, h * 0.28);
      for (const cx of [0.32, 0.68]) {
        const flicker = 0.6 + 0.4 * Math.sin(t / 180 + cx * 10);
        const glow = ctx.createRadialGradient(w * cx, h * 0.7, 4, w * cx, h * 0.7, w * 0.16);
        glow.addColorStop(0, `rgba(242,96,43,${0.45 * flicker})`);
        glow.addColorStop(1, 'rgba(242,96,43,0)');
        ctx.fillStyle = glow;
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#55595c';
        ctx.beginPath();
        ctx.ellipse(w * cx, h * 0.7, w * 0.11, h * 0.045, 0, 0, Math.PI * 2);
        ctx.fill();
      }
      // Steam
      for (const p of steam) {
        if (!reduce) p.y -= p.s;
        if (p.y < 0.05) Object.assign(p, { y: 0.7, x: (Math.random() < 0.5 ? 0.32 : 0.68) + (Math.random() - 0.5) * 0.15 });
        const a = Math.max(0, (p.y - 0.05) / 0.65) * 0.18;
        ctx.fillStyle = `rgba(255,255,255,${a})`;
        ctx.beginPath();
        ctx.arc(w * (p.x + Math.sin(t / 900 + p.r) * 0.01), h * p.y, p.r * devicePixelRatio, 0, Math.PI * 2);
        ctx.fill();
      }
      // Scanline noise
      ctx.fillStyle = 'rgba(255,255,255,0.025)';
      for (let y = (t / 20) % 6; y < h; y += 6) ctx.fillRect(0, y, w, 1);

      if (!reduce) raf = requestAnimationFrame(draw);
    };
    raf = requestAnimationFrame(draw);
    return () => cancelAnimationFrame(raf);
  }, []);

  return (
    <div className="relative overflow-hidden rounded-2xl bg-stone-900 shadow-lg">
      <canvas ref={ref} className="block aspect-video w-full" role="img" aria-label={`Simulated kitchen camera: ${title}`} />
      <div className="absolute top-3 left-3 flex items-center gap-2 rounded-full bg-black/50 px-3 py-1 text-xs font-semibold text-white">
        <span className="size-2 animate-pulse rounded-full bg-tomato-500" aria-hidden="true" />
        LIVE · {title}
      </div>
      <div className="absolute right-3 bottom-3 rounded-md bg-black/50 px-2 py-1 text-[11px] text-white/80">
        Simulated feed — real camera (WebRTC) coming later
      </div>
    </div>
  );
}
