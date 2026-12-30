import { useState } from "react";
import { Link } from "react-router-dom";
import { api } from "../api.js";
import { Alerte, MessageNavigation } from "../composants/Alerte.jsx";
import Confirmation from "../composants/Confirmation.jsx";
import Pagination from "../composants/Pagination.jsx";
import { useListe } from "../hooks.js";
import { useSession } from "../session.jsx";

export default function Utilisateurs() {
  const { estAdmin } = useSession();
  const { donnees, erreur, recharger, page, filtres, filtrer, allerPage } = useListe(
    "utilisateurs/",
    ["login"],
  );
  const [aBasculer, setABasculer] = useState(null);

  function chercher(e) {
    e.preventDefault();
    filtrer({ login: new FormData(e.currentTarget).get("login") });
  }

  return (
    <>
      <h1>
        {estAdmin
          ? "Bienvenue — Gérez vos utilisateurs efficacement"
          : "Bienvenue dans l'espace dédié aux utilisateurs"}
      </h1>
      <MessageNavigation />
      <div className="barre">
        <form key={filtres.login} onSubmit={chercher}>
          <input
            type="search"
            name="login"
            placeholder="Rechercher par login"
            aria-label="Rechercher par login"
            defaultValue={filtres.login}
          />
          <button className="btn btn-orange">Chercher</button>
          <button type="button" className="btn" onClick={() => filtrer({})}>
            Réinitialiser
          </button>
        </form>
      </div>
      <Alerte>{erreur?.message}</Alerte>

      {donnees && (
        <section className="panneau">
          <h2>Liste des utilisateurs ({donnees.count})</h2>
          <div className="defilement">
            <table>
              <thead>
                <tr>
                  <th>Login</th>
                  <th>Email</th>
                  <th>Rôle</th>
                  <th>État</th>
                  {estAdmin && <th>Actions</th>}
                </tr>
              </thead>
              <tbody>
                {donnees.results.map((u) => (
                  <tr key={u.id} className={u.role === "ADMIN" ? "admin" : undefined}>
                    <td>{u.login}</td>
                    <td>{u.email}</td>
                    <td>{u.role}</td>
                    <td>
                      <span className={u.etat ? "etat etat-actif" : "etat etat-inactif"}>
                        {u.etat ? "Activé" : "Désactivé"}
                      </span>
                    </td>
                    {estAdmin && (
                      <td>
                        <div className="actions">
                          <Link to={`/utilisateurs/${u.id}/modifier`} className="btn btn-petit">
                            Modifier
                          </Link>
                          <button
                            type="button"
                            className="btn btn-petit"
                            onClick={() => setABasculer(u)}
                          >
                            {u.etat ? "Désactiver" : "Activer"}
                          </button>
                        </div>
                      </td>
                    )}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          {donnees.count === 0 && <p className="vide">Aucun utilisateur trouvé.</p>}
          <Pagination total={donnees.count} taille={5} page={page} allerPage={allerPage} />
        </section>
      )}

      {aBasculer && (
        <Confirmation
          libelle={aBasculer.etat ? "Désactiver" : "Activer"}
          danger={aBasculer.etat}
          fermer={() => setABasculer(null)}
          action={async () => {
            await api.post(`utilisateurs/${aBasculer.id}/etat/`, { etat: !aBasculer.etat });
            recharger();
          }}
        >
          Voulez-vous vraiment {aBasculer.etat ? "désactiver" : "activer"} le compte{" "}
          <strong>{aBasculer.login}</strong> ?
        </Confirmation>
      )}
    </>
  );
}
