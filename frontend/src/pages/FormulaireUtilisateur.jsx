import { Link, useNavigate, useParams } from "react-router-dom";
import { api } from "../api.js";
import { Alerte } from "../composants/Alerte.jsx";
import { useEnvoi, useRessource } from "../hooks.js";
import { useSession } from "../session.jsx";

export default function FormulaireUtilisateur() {
  const { id } = useParams();
  const naviguer = useNavigate();
  const { utilisateur: moi, setUtilisateur } = useSession();
  const { donnees: compte, erreur: erreurChargement } = useRessource(`utilisateurs/${id}/`);
  const { envoyer, envoi, erreur } = useEnvoi(async (donnees) => {
    const modifie = await api.patch(`utilisateurs/${id}/`, Object.fromEntries(donnees));
    naviguer("/utilisateurs", { state: { message: "Utilisateur modifié avec succès." } });
    if (modifie.id === moi.id) setUtilisateur(modifie);
  });

  if (erreurChargement) return <Alerte>{erreurChargement.message}</Alerte>;
  if (!compte) return null;
  return (
    <section className="carte">
      <h1>Modifier l'utilisateur {compte.login}</h1>
      <Alerte>{erreur}</Alerte>
      <form onSubmit={envoyer}>
        <div className="champ">
          <label htmlFor="login">Login</label>
          <input id="login" name="login" maxLength={50} defaultValue={compte.login} required />
        </div>
        <div className="champ">
          <label htmlFor="email">Email</label>
          <input id="email" name="email" type="email" defaultValue={compte.email} required />
        </div>
        <div className="champ">
          <label htmlFor="role">Rôle</label>
          <select id="role" name="role" defaultValue={compte.role}>
            <option value="ADMIN">ADMIN</option>
            <option value="USER">USER</option>
          </select>
        </div>
        <div className="actions">
          <button className="btn btn-orange" disabled={envoi}>
            Enregistrer
          </button>
          <Link to="/utilisateurs" className="btn">
            Retour
          </Link>
        </div>
      </form>
    </section>
  );
}
