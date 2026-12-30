import { useState } from "react";
import { Link } from "react-router-dom";
import { api } from "../api.js";
import { Alerte } from "../composants/Alerte.jsx";
import CartePublique from "../composants/CartePublique.jsx";
import { useEnvoi } from "../hooks.js";

export default function MotDePasseOublie() {
  const [message, setMessage] = useState("");
  const { envoyer, envoi, erreur } = useEnvoi(async (donnees) => {
    const reponse = await api.post("auth/mot-de-passe-oublie/", { email: donnees.get("email") });
    setMessage(reponse.detail);
  });

  return (
    <CartePublique titre="Réinitialisation du mot de passe">
      <Alerte>{erreur}</Alerte>
      <Alerte type="succes">{message}</Alerte>
      {!message && (
        <form onSubmit={envoyer}>
          <div className="champ">
            <label htmlFor="email">Adresse email de récupération</label>
            <input id="email" name="email" type="email" placeholder="exemple@oncf.ma" required />
          </div>
          <button className="btn btn-orange btn-large" disabled={envoi}>
            Recevoir le lien
          </button>
        </form>
      )}
      <p className="liens">
        <Link to="/connexion">Retour à la connexion</Link>
      </p>
    </CartePublique>
  );
}
