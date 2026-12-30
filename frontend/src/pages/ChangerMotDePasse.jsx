import { useState } from "react";
import { Link } from "react-router-dom";
import { api, jeton } from "../api.js";
import { Alerte } from "../composants/Alerte.jsx";
import ChampMotDePasse from "../composants/ChampMotDePasse.jsx";
import { useEnvoi } from "../hooks.js";

export default function ChangerMotDePasse() {
  const [message, setMessage] = useState("");
  const { envoyer, envoi, erreur } = useEnvoi(async (donnees, formulaire) => {
    setMessage("");
    const reponse = await api.post("auth/changer-mot-de-passe/", Object.fromEntries(donnees));
    jeton.ecrire(reponse.jeton);
    formulaire.reset();
    setMessage("Mot de passe changé avec succès.");
  });

  return (
    <section className="carte">
      <h1>Changement de mot de passe</h1>
      <Alerte>{erreur}</Alerte>
      <Alerte type="succes">{message}</Alerte>
      <form onSubmit={envoyer}>
        <ChampMotDePasse
          libelle="Ancien mot de passe"
          name="ancien"
          autoComplete="current-password"
        />
        <ChampMotDePasse
          libelle="Nouveau mot de passe (4 caractères minimum)"
          name="nouveau"
          minLength={4}
          autoComplete="new-password"
        />
        <ChampMotDePasse
          libelle="Confirmer le nouveau mot de passe"
          name="confirmation"
          autoComplete="new-password"
        />
        <div className="actions">
          <button className="btn btn-orange" disabled={envoi}>
            Enregistrer
          </button>
          <Link to="/mon-compte" className="btn">
            Retour
          </Link>
        </div>
      </form>
    </section>
  );
}
