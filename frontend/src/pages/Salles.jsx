import { useState } from "react";
import { Link } from "react-router-dom";
import { api } from "../api.js";
import { Alerte, MessageNavigation } from "../composants/Alerte.jsx";
import Confirmation from "../composants/Confirmation.jsx";
import Pagination from "../composants/Pagination.jsx";
import { useListe } from "../hooks.js";
import { useSession } from "../session.jsx";

const PHOTO_DEFAUT = "/salle-defaut.svg";

export default function Salles() {
  const { estAdmin } = useSession();
  const { donnees, erreur, recharger, page, filtres, filtrer, allerPage } = useListe("salles/", [
    "nom",
  ]);
  const [aSupprimer, setASupprimer] = useState(null);

  function chercher(e) {
    e.preventDefault();
    filtrer({ nom: new FormData(e.currentTarget).get("nom") });
  }

  return (
    <>
      <h1>Bienvenue — Gérez et organisez vos réunions en toute simplicité</h1>
      <MessageNavigation />
      <div className="barre">
        <form key={filtres.nom} onSubmit={chercher}>
          <input
            type="search"
            name="nom"
            placeholder="Nom de la salle"
            aria-label="Nom de la salle"
            defaultValue={filtres.nom}
          />
          <button className="btn btn-orange">Chercher</button>
        </form>
        {estAdmin && (
          <Link to="/salles/nouvelle" className="btn btn-orange">
            Ajouter une salle
          </Link>
        )}
      </div>
      <Alerte>{erreur?.message}</Alerte>

      {donnees && (
        <section className="panneau">
          <h2>Liste des salles ({donnees.count})</h2>
          {donnees.count === 0 && <p className="vide">Aucune salle trouvée.</p>}
          <div className="grille-salles">
            {donnees.results.map((salle) => (
              <article key={salle.id} className="salle">
                <img
                  src={salle.photo ?? PHOTO_DEFAUT}
                  alt=""
                  loading="lazy"
                  onError={(e) => {
                    e.currentTarget.onerror = null;
                    e.currentTarget.src = PHOTO_DEFAUT;
                  }}
                />
                <h3>{salle.nom}</h3>
                <p>
                  <strong>Localisation :</strong> {salle.position}
                </p>
                <p>
                  <strong>Capacité :</strong> {salle.capacite} personnes
                </p>
                <div className="actions">
                  <Link to={`/salles/${salle.id}/reserver`} className="btn btn-orange">
                    Réserver
                  </Link>
                  {estAdmin && (
                    <>
                      <Link to={`/salles/${salle.id}/modifier`} className="btn">
                        Modifier
                      </Link>
                      <button
                        type="button"
                        className="btn btn-danger-discret"
                        onClick={() => setASupprimer(salle)}
                      >
                        Supprimer
                      </button>
                    </>
                  )}
                </div>
              </article>
            ))}
          </div>
          <Pagination total={donnees.count} taille={6} page={page} allerPage={allerPage} />
        </section>
      )}

      {aSupprimer && (
        <Confirmation
          libelle="Supprimer"
          fermer={() => setASupprimer(null)}
          action={async () => {
            await api.supprimer(`salles/${aSupprimer.id}/`);
            recharger();
          }}
        >
          Voulez-vous vraiment supprimer <strong>{aSupprimer.nom}</strong> ?
        </Confirmation>
      )}
    </>
  );
}
