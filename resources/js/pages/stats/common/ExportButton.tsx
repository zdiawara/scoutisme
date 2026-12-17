import { Button, ButtonProps } from "react-bootstrap";
import { Download } from "react-bootstrap-icons";
import { FC } from "react";

type ExportButtonProps = Omit<ButtonProps, "children"> & {
  label?: string;
};

export const ExportButton: FC<ExportButtonProps> = ({
  label = "Exporter",
  variant = "light",
  size = "sm",
  className,
  ...props
}) => {
  return (
    <Button variant={variant} size={size} className={className} {...props}>
      <Download className="me-1" size={14} />
      {label}
    </Button>
  );
};
