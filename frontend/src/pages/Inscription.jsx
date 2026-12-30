import { Link, useNavigate } from "react-router-dom";
import { api } from "../api.js";
import { Alerte } from "../composants/Alerte.jsx";
import CartePublique from "../composants/CartePublique.jsx";
import ChampMotDePasse from "../composants/ChampMotDePasse.jsx";
import { useEnvoi } from "../hooks.js";

export default function Inscription() {
  const naviguer = useNavigate();
  const { envoyer, envoi, erreur } = useEnvoi(async (donnees) => {
    await api.post("auth/inscription/", Object.fromEntries(donnees));
    naviguer("/connexion", {
      state: { message: "Votre compte a été créé. Vous pouvez maintenant vous connecter." },
    });
  });

  return (
    <CartePublique titre="Créer un nouveau compte">
      <Alerte>{erreur}</Alerte>
      <form onSubmit={envoyer}>
        <div className="champ">
          <label htmlFor="login">Login (4 caractères minimum)</label>
          <input
            id="login"
            name="login"
            minLength={4}
            maxLength={50}
            autoComplete="username"
            required
          />
        </div>
        <div className="champ">
          <label htmlFor="email">Email</label>
          <input id="email" name="email" type="email" autoComplete="email" required />
        </div>
        <ChampMotDePasse
          libelle="Mot de passe"
          name="mot_de_passe"
          minLength={3}
          autoComplete="new-password"
        />
        <ChampMotDePasse
          libelle="Confirmer le mot de passe"
          name="confirmation"
          autoComplete="new-password"
        />
        <button className="btn btn-orange btn-large" disabled={envoi}>
          Créer le compte
        </button>
      </form>
      <p className="liens">
        <Link to="/connexion">Retour à la connexion</Link>
      </p>
    </CartePublique>
  );
}
