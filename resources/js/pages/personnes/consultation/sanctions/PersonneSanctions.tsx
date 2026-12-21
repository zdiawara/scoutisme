import { FC, FormEvent, useState } from "react";
import { Alert, Button, Form, ListGroup, Stack } from "react-bootstrap";
import * as Icon from "react-bootstrap-icons";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { personneApi } from "api";
import { PersonneResource, SanctionResource } from "types/personne.type";
import { QUERY_KEY } from "utils/constants";
import { useDroits } from "hooks/useDroits";

type Props = { personne: PersonneResource };

const SANCTION_TYPES = [
  ["avertissement", "Avertissement"],
  ["blame", "Blâme"],
  ["suspension", "Suspension temporaire"],
  ["exclusion_temporaire", "Exclusion temporaire"],
  ["exclusion_definitive", "Exclusion définitive"],
] as const;

export const PersonneSanctions: FC<Props> = ({ personne }) => {
  const droits = useDroits();
  const queryClient = useQueryClient();
  const canManage = droits.personne.scouts.creer;
  const [type, setType] = useState("avertissement");
  const [motif, setMotif] = useState("");
  const [dateSanction, setDateSanction] = useState(() => new Date().toISOString().slice(0, 10));
  const [dateFin, setDateFin] = useState("");
  const [observations, setObservations] = useState("");
  const [error, setError] = useState<string | null>(null);

  const { data, isLoading } = useQuery({
    queryKey: [QUERY_KEY.personnes, personne.id, "sanctions"],
    queryFn: () => personneApi.findSanctions(personne.id),
    select: (response) => response.data,
  });

  const save = async (event: FormEvent) => {
    event.preventDefault();
    setError(null);
    try {
      await personneApi.createSanction(personne.id, {
        type,
        motif,
        date_sanction: dateSanction,
        date_fin: dateFin || null,
        observations: observations || null,
      });
      setMotif("");
      setDateFin("");
      setObservations("");
      await queryClient.invalidateQueries([QUERY_KEY.personnes, personne.id, "sanctions"]);
    } catch {
      setError("Impossible d’enregistrer la sanction.");
    }
  };

  const remove = async (sanction: SanctionResource) => {
    if (!window.confirm("Supprimer cette sanction ?")) return;
    await personneApi.deleteSanction(personne.id, sanction.id);
    await queryClient.invalidateQueries([QUERY_KEY.personnes, personne.id, "sanctions"]);
  };

  return (
    <Stack gap={2} className="mb-3">
      <ListGroup>
        <ListGroup.Item className="bg-gray-100">
          <Icon.ExclamationTriangle className="me-1" />
          <span className="fs-5">Sanctions</span>
        </ListGroup.Item>
        {isLoading ? (
          <ListGroup.Item className="text-muted">Chargement...</ListGroup.Item>
        ) : data?.length ? (
          data.map((sanction) => (
            <ListGroup.Item key={sanction.id}>
              <div className="d-flex align-items-start">
                <div>
                  <strong>{sanction.type_label}</strong>
                  <div>{sanction.motif}</div>
                  <small className="text-muted">
                    Le {sanction.date_sanction}
                    {sanction.date_fin ? ` jusqu’au ${sanction.date_fin}` : ""}
                  </small>
                  {sanction.observations && <div className="text-muted mt-1">{sanction.observations}</div>}
                </div>
                {canManage && (
                  <Button variant="outline-danger" size="sm" className="ms-auto" onClick={() => remove(sanction)}>
                    <Icon.Trash />
                  </Button>
                )}
              </div>
            </ListGroup.Item>
          ))
        ) : (
          <ListGroup.Item className="text-muted">Aucune sanction enregistrée.</ListGroup.Item>
        )}
      </ListGroup>

      {canManage && (
        <ListGroup>
          <ListGroup.Item className="bg-gray-100">Ajouter une sanction</ListGroup.Item>
          <ListGroup.Item>
            {error && <Alert variant="danger">{error}</Alert>}
            <Form onSubmit={save}>
              <Form.Group className="mb-2">
                <Form.Label>Type</Form.Label>
                <Form.Select value={type} onChange={(event) => setType(event.target.value)}>
                  {SANCTION_TYPES.map(([value, label]) => (
                    <option key={value} value={value}>{label}</option>
                  ))}
                </Form.Select>
              </Form.Group>
              <Form.Group className="mb-2">
                <Form.Label>Motif</Form.Label>
                <Form.Control required as="textarea" rows={2} value={motif} onChange={(event) => setMotif(event.target.value)} />
              </Form.Group>
              <Stack direction="horizontal" gap={2} className="mb-2">
                <Form.Group>
                  <Form.Label>Date</Form.Label>
                  <Form.Control required type="date" value={dateSanction} onChange={(event) => setDateSanction(event.target.value)} />
                </Form.Group>
                <Form.Group>
                  <Form.Label>Fin (optionnelle)</Form.Label>
                  <Form.Control type="date" value={dateFin} onChange={(event) => setDateFin(event.target.value)} />
                </Form.Group>
              </Stack>
              <Form.Group className="mb-2">
                <Form.Label>Observations</Form.Label>
                <Form.Control as="textarea" rows={2} value={observations} onChange={(event) => setObservations(event.target.value)} />
              </Form.Group>
              <Button type="submit" variant="primary">Enregistrer</Button>
            </Form>
          </ListGroup.Item>
        </ListGroup>
      )}
    </Stack>
  );
};
