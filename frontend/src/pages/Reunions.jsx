import { useState } from "react";
import { Link } from "react-router-dom";
import { api } from "../api.js";
import { Alerte, MessageNavigation } from "../composants/Alerte.jsx";
import Confirmation from "../composants/Confirmation.jsx";
import Pagination from "../composants/Pagination.jsx";
import { useListe, useRessource } from "../hooks.js";

const formaterDate = (date) => date.split("-").reverse().join("/");

export default function Reunions() {
  const { donnees, erreur, recharger, page, filtres, filtrer, allerPage } = useListe("reunions/", [
    "date",
    "salle",
  ]);
  const { donnees: salles } = useRessource("salles/", { taille: 100 });
  const [aSupprimer, setASupprimer] = useState(null);

  function chercher(e) {
    e.preventDefault();
    filtrer(Object.fromEntries(new FormData(e.currentTarget)));
  }

  return (
    <>
      <h1>Bienvenue — Gérez et suivez vos réservations facilement</h1>
      <MessageNavigation />
      <div className="barre">
        <form key={`${filtres.date}-${filtres.salle}-${Boolean(salles)}`} onSubmit={chercher}>
          <label>
            Date <input type="date" name="date" defaultValue={filtres.date} />
          </label>
          <label>
            Salle{" "}
            <select name="salle" defaultValue={filtres.salle}>
              <option value="">Toutes les salles</option>
              {salles?.results.map((salle) => (
                <option key={salle.id} value={salle.id}>
                  {salle.nom}
                </option>
              ))}
            </select>
          </label>
          <button className="btn btn-orange">Chercher</button>
          <button type="button" className="btn" onClick={() => filtrer({})}>
            Réinitialiser
          </button>
        </form>
      </div>
      <Alerte>{erreur?.message}</Alerte>

      {donnees && (
        <section className="panneau">
          <h2>Liste des réunions ({donnees.count})</h2>
          <div className="defilement">
            <table>
              <thead>
                <tr>
                  <th>Objectif</th>
                  <th>Date</th>
                  <th>Heures</th>
                  <th>Organisateur</th>
                  <th>Salle</th>
                  <th>Participants</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {donnees.results.map((r) => (
                  <tr key={r.id} className={r.est_passee ? "passee" : undefined}>
                    <td>{r.objectif}</td>
                    <td className="insecable">{formaterDate(r.date)}</td>
                    <td className="insecable">
                      {r.heure_debut} – {r.heure_fin}
                    </td>
                    <td>{r.organisateur.login}</td>
                    <td>{r.salle_nom}</td>
                    <td>{r.participants_details.map((p) => p.login).join(", ")}</td>
                    <td>
                      {r.modifiable ? (
                        <div className="actions">
                          <Link to={`/reunions/${r.id}/modifier`} className="btn btn-petit">
                            Modifier
                          </Link>
                          <button
                            type="button"
                            className="btn btn-petit btn-danger-discret"
                            onClick={() => setASupprimer(r)}
                          >
                            Supprimer
                          </button>
                        </div>
                      ) : (
                        <span className="discret">
                          {r.est_passee ? "Réunion passée" : "Non autorisé"}
                        </span>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          {donnees.count === 0 && <p className="vide">Aucune réunion trouvée.</p>}
          <Pagination total={donnees.count} taille={5} page={page} allerPage={allerPage} />
        </section>
      )}

      {aSupprimer && (
        <Confirmation
          libelle="Supprimer"
          fermer={() => setASupprimer(null)}
          action={async () => {
            await api.supprimer(`reunions/${aSupprimer.id}/`);
            recharger();
          }}
        >
          Voulez-vous vraiment supprimer la réunion <strong>{aSupprimer.objectif}</strong> ?
        </Confirmation>
      )}
    </>
  );
}
