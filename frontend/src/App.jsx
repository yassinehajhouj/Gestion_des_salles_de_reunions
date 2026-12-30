import { Navigate, Outlet, Route, Routes } from "react-router-dom";
import Menu from "./composants/Menu.jsx";
import ChangerMotDePasse from "./pages/ChangerMotDePasse.jsx";
import Connexion from "./pages/Connexion.jsx";
import FormulaireReunion from "./pages/FormulaireReunion.jsx";
import FormulaireSalle from "./pages/FormulaireSalle.jsx";
import FormulaireUtilisateur from "./pages/FormulaireUtilisateur.jsx";
import Inscription from "./pages/Inscription.jsx";
import MonCompte from "./pages/MonCompte.jsx";
import MotDePasseOublie from "./pages/MotDePasseOublie.jsx";
import Reinitialiser from "./pages/Reinitialiser.jsx";
import Reunions from "./pages/Reunions.jsx";
import Salles from "./pages/Salles.jsx";
import Utilisateurs from "./pages/Utilisateurs.jsx";
import { useSession } from "./session.jsx";

function PagesPubliques() {
  return useSession().utilisateur ? <Navigate to="/salles" replace /> : <Outlet />;
}

function PagesConnectees() {
  if (!useSession().utilisateur) return <Navigate to="/connexion" replace />;
  return (
    <>
      <Menu />
      <main>
        <Outlet />
      </main>
    </>
  );
}

function PagesAdmin() {
  return useSession().estAdmin ? <Outlet /> : <Navigate to="/salles" replace />;
}

export default function App() {
  return (
    <Routes>
      <Route element={<PagesPubliques />}>
        <Route path="/connexion" element={<Connexion />} />
        <Route path="/inscription" element={<Inscription />} />
        <Route path="/mot-de-passe-oublie" element={<MotDePasseOublie />} />
      </Route>
      <Route path="/reinitialiser/:uid/:jeton" element={<Reinitialiser />} />
      <Route element={<PagesConnectees />}>
        <Route path="/salles" element={<Salles />} />
        <Route path="/salles/:idSalle/reserver" element={<FormulaireReunion />} />
        <Route path="/reunions" element={<Reunions />} />
        <Route path="/reunions/:id/modifier" element={<FormulaireReunion />} />
        <Route path="/utilisateurs" element={<Utilisateurs />} />
        <Route path="/mon-compte" element={<MonCompte />} />
        <Route path="/mon-compte/mot-de-passe" element={<ChangerMotDePasse />} />
        <Route element={<PagesAdmin />}>
          <Route path="/salles/nouvelle" element={<FormulaireSalle />} />
          <Route path="/salles/:id/modifier" element={<FormulaireSalle />} />
          <Route path="/utilisateurs/:id/modifier" element={<FormulaireUtilisateur />} />
        </Route>
      </Route>
      <Route path="*" element={<Navigate to="/salles" replace />} />
    </Routes>
  );
}
