/** Mise en page commune aux écrans accessibles sans connexion. */
export default function CartePublique({ titre, children }) {
  return (
    <main className="page-publique">
      <section className="carte carte-etroite">
        <img src="/logo-oncf.png" alt="ONCF" className="logo" />
        <h1>{titre}</h1>
        {children}
      </section>
    </main>
  );
}
