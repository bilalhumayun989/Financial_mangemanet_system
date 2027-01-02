{{--
  The colours of the whole software, in one place. Every page uses these names, so a colour is changed only here.
  The two base colours are --tint (#EFF5FF) and --mist (#EFF3F9); all others are darker shades of the same blue.
  Red, green and amber stay for delete / debit, done / credit and warnings. Prints have their own black on white.
--}}
<style>
:root{
  --tint:#EFF5FF;        /* table headings, selected lines, totals */
  --mist:#EFF3F9;        /* page background, read-only boxes */
  --surface:#F8FAFE;     /* quiet areas inside a white card */
  --soft:#DFE9F9;        /* pressed or open menu, badges */
  --line-soft:#E9EFF8;
  --line:#DAE4F2;
  --line-strong:#C0CFE5;
  --accent-soft:#A9C4EA;
  --accent:#5B8ACC;
  --strong:#2B5797;      /* main buttons, links */
  --deep:#1F4479;        /* main button under the mouse */
  --ink:#182B49;
  --text:#374A68;
  --muted:#586A87;
  --faint:#6F819E;
  --off:#B4C1D5;         /* buttons that cannot be pressed now */
  --chart-sale:#257DE0;      /* Dashboard charts */
  --chart-purchase:#F47230;
  --chart-profit:#16A34A;
  --chart-loss:#DC2626;
  --chart-3:#00B894;         /* yarn kinds: sale blue, purchase orange, then these */
  --chart-4:#F2A600;
  --chart-5:#EE7FAC;
  --chart-other:#AEBBCD;
  --on-strong:#FFFFFF;
  --glow:rgba(91,138,204,.22);
  --shadow-card:0 1px 2px rgba(31,68,121,.05),0 6px 20px rgba(31,68,121,.05);
  --shadow-pop:0 12px 36px rgba(31,68,121,.16);
}
</style>
