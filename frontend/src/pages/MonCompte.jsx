import { useState } from "react";
import { Link } from "react-router-dom";
import { api } from "../api.js";
import { Alerte } from "../composants/Alerte.jsx";
import { useEnvoi } from "../hooks.js";
import { useSession } from "../session.jsx";

export default function MonCompte() {
  const { utilisateur, setUtilisateur } = useSession();
  const [message, setMessage] = useState("");
  const { envoyer, envoi, erreur } = useEnvoi(async (donnees) => {
    setMessage("");
    setUtilisateur(await api.patch("auth/moi/", Object.fromEntries(donnees)));
    setMessage("Votre compte a été mis à jour.");
  });

  return (
    <section className="carte">
      <h1>Mon compte</h1>
      <Alerte>{erreur}</Alerte>
      <Alerte type="succes">{message}</Alerte>
      <form onSubmit={envoyer}>
        <div className="champ">
          <label htmlFor="login">Login</label>
          <input id="login" name="login" maxLength={50} defaultValue={utilisateur.login} required />
        </div>
        <div className="champ">
          <label htmlFor="email">Adresse email</label>
          <input id="email" name="email" type="email" defaultValue={utilisateur.email} required />
        </div>
        <div className="actions">
          <button className="btn btn-orange" disabled={envoi}>
            Enregistrer
          </button>
          <Link to="/mon-compte/mot-de-passe" className="btn">
            Changer mon mot de passe
          </Link>
        </div>
      </form>
    </section>
  );
}
