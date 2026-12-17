import { FC } from "react";
import { Form } from "react-bootstrap";
import { yearOptions } from "utils/csv";

type AnneeFilterProps = {
  value: number;
  onChange: (annee: number) => void;
  label?: string;
};

export const AnneeFilter: FC<AnneeFilterProps> = ({ value, onChange, label = "Année" }) => {
  return (
    <Form.Group className="d-inline-flex align-items-center gap-2 mb-0">
      <Form.Label className="mb-0 text-muted small">{label}</Form.Label>
      <Form.Select
        size="sm"
        style={{ width: "auto" }}
        value={value}
        onChange={(e) => onChange(parseInt(e.target.value, 10))}
      >
        {yearOptions().map((year) => (
          <option key={year} value={year}>
            {year}
          </option>
        ))}
      </Form.Select>
    </Form.Group>
  );
};
